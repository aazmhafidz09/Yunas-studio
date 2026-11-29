<?php

namespace Tests\Feature\Pembayaran;

use App\Models\Expense;
use App\Models\Gateway;
use App\Models\Pembayaran;
use App\Models\Transaksi;

/**
 * Bagian A1/A2: income tidak dobel saat booking online ditautkan, dan paid_at Xendit tersimpan.
 */
class LunasiBookingOnlineTest extends PembayaranTestCase
{
    private function incomeCount(array $names): int
    {
        return Expense::where('type', 'income')->whereIn('name', $names)->count();
    }

    /** Kasus 1: gateway DP via Xendit, lalu pelunasan cash di kasir. */
    public function test_gateway_dp_lalu_lunas_cash(): void
    {
        $gateway = $this->makeGateway();
        $this->webhook($gateway, 50000, '2026-11-28T03:15:00.000Z')->assertOk();
        $gateway->refresh();
        $this->assertSame('dp', $gateway->status);
        $this->assertSame(0, $this->incomeCount([$gateway->receipt_code]), 'webhook DP tidak boleh mencatat income');

        $totalIncomeRows = Expense::where('type', 'income')->count();
        $balanceBefore = $this->balance();

        $this->actingAs($this->kasir())
            ->postJson(route('transaksi.gateway.link'), [
                'gateway_id' => $gateway->transaction_id,
                'pelunasan' => 110000,
                'payment_type' => 'Cash',
            ])->assertOk();

        $trx = Transaksi::where('gateway_id', $gateway->transaction_id)->firstOrFail();
        $this->assertSame(1, $this->incomeCount([$trx->receipt_code]));
        $this->assertSame($totalIncomeRows + 1, Expense::where('type', 'income')->count());
        $this->assertEqualsWithDelta($balanceBefore + 160000, $this->balance(), 0.001);

        $rows = Pembayaran::where('transaksi_id', $trx->transaction_id)->orderBy('id')->get();
        $this->assertSame(['dp', 'pelunasan'], $rows->pluck('jenis')->all());
        $this->assertSame('2026-11-28 10:15:00', $rows[0]->paid_at->format('Y-m-d H:i:s'), 'DP pakai paid_at Xendit (WIB)');
        $this->assertSame('xendit', $rows[0]->metode);
        $this->assertSame('cash', $rows[1]->metode);
    }

    /** Kasus 2: gateway lunas penuh via Xendit (webhook sudah mencatat income) -> income dipindahkan, tidak dobel. */
    public function test_gateway_lunas_penuh_xendit_income_dipindah(): void
    {
        $gateway = $this->makeGateway(['total_price' => 300000]);
        $balanceStart = $this->balance();
        $incomeRowsStart = Expense::where('type', 'income')->count();

        $this->webhook($gateway, 300000, '2026-11-27T15:30:00.000Z')->assertOk();
        $gateway->refresh();
        $this->assertSame('sudah dibayar', $gateway->status);
        $this->assertSame('2026-11-27 22:30:00', $gateway->paid_at->format('Y-m-d H:i:s'));
        $this->assertSame(1, $this->incomeCount([$gateway->receipt_code]));
        $this->assertEqualsWithDelta($balanceStart + 300000, $this->balance(), 0.001);

        $this->actingAs($this->kasir())
            ->postJson(route('transaksi.gateway.link'), ['gateway_id' => $gateway->transaction_id])
            ->assertOk();

        $trx = Transaksi::where('gateway_id', $gateway->transaction_id)->firstOrFail();
        $this->assertSame(0, $this->incomeCount([$gateway->receipt_code, $gateway->order_id]), 'income lama dipindah');
        $this->assertSame(1, $this->incomeCount([$trx->receipt_code]));
        $this->assertSame($incomeRowsStart + 1, Expense::where('type', 'income')->count(), 'total baris income hanya +1');
        $this->assertEqualsWithDelta($balanceStart + 300000, $this->balance(), 0.001, 'balance hanya bertambah sekali');

        $row = Pembayaran::where('transaksi_id', $trx->transaction_id)->sole();
        $this->assertSame('penuh', $row->jenis);
        $this->assertSame('2026-11-27 22:30:00', $row->paid_at->format('Y-m-d H:i:s'));
    }

    /** Kasus 3: gateway di-set lunas manual oleh admin (tanpa webhook, tanpa income) -> income dibuat baru. */
    public function test_gateway_lunas_manual_tanpa_income(): void
    {
        $gateway = $this->makeGateway(['status' => 'sudah dibayar', 'payment_type' => 'Cash', 'total_price' => 250000]);
        $this->assertSame(0, $this->incomeCount([$gateway->receipt_code, $gateway->order_id]));
        $balanceBefore = $this->balance();
        $incomeRows = Expense::where('type', 'income')->count();

        $this->actingAs($this->admin())
            ->postJson(route('transaksi.gateway.link'), ['gateway_id' => $gateway->transaction_id])
            ->assertOk();

        $trx = Transaksi::where('gateway_id', $gateway->transaction_id)->firstOrFail();
        $this->assertSame(1, $this->incomeCount([$trx->receipt_code]));
        $this->assertSame($incomeRows + 1, Expense::where('type', 'income')->count());
        $this->assertEqualsWithDelta($balanceBefore + 250000, $this->balance(), 0.001);

        // Data lama tanpa paid_at: tanggal dari updated_at gateway.
        $row = Pembayaran::where('transaksi_id', $trx->transaction_id)->sole();
        $this->assertSame($gateway->updated_at->format('Y-m-d H:i:s'), $row->paid_at->format('Y-m-d H:i:s'));
    }

    public function test_tautan_ganda_ditolak(): void
    {
        $gateway = $this->makeGateway(['status' => 'sudah dibayar', 'total_price' => 200000]);
        $this->actingAs($this->kasir())->postJson(route('transaksi.gateway.link'), ['gateway_id' => $gateway->transaction_id])->assertOk();
        $this->actingAs($this->kasir())->postJson(route('transaksi.gateway.link'), ['gateway_id' => $gateway->transaction_id])->assertStatus(422);
        $this->assertSame(1, Transaksi::where('gateway_id', $gateway->transaction_id)->count());
    }

    public function test_webhook_tanpa_paid_at_fallback_now(): void
    {
        $gateway = $this->makeGateway();
        $this->webhook($gateway, 50000)->assertOk();
        $this->assertTrue(Gateway::find($gateway->transaction_id)->paid_at->diffInMinutes(now()) < 2);
    }
}
