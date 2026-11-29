<?php

namespace Tests\Feature\Pembayaran;

use App\Models\Pembayaran;
use App\Models\Transaksi;

/**
 * Bagian B: validasi "Tanggal Bayar" di server.
 */
class TanggalBayarTest extends PembayaranTestCase
{
    private function makeTransaksi(string $as = 'kasir', array $extra = []): Transaksi
    {
        $user = $as === 'admin' ? $this->admin() : $this->kasir();
        $phone = '0898' . random_int(10000000, 99999999);

        $this->actingAs($user)->post(route('transaksi.store'), array_merge([
            'customer_name' => 'QA Tanggal Bayar',
            'phone_number' => $phone,
            'packet_id' => $this->packet()->id,
            'status' => 'belum dibayar',
            'note' => '',
        ], $extra));

        return Transaksi::where('phone_number', $phone)->latest('transaction_id')->firstOrFail();
    }

    private function setStatus(Transaksi $t, string $as, array $data)
    {
        $user = $as === 'admin' ? $this->admin() : $this->kasir();
        return $this->actingAs($user)->from('/transaksi')
            ->put(route('transaksi.update-status', $t->transaction_id), array_merge(['field' => 'status'], $data));
    }

    public function test_default_sekarang_dan_created_by(): void
    {
        $t = $this->makeTransaksi('kasir', ['status' => 'dp', 'dp_amount' => 100000, 'payment_type' => 'Cash']);
        $row = Pembayaran::where('transaksi_id', $t->transaction_id)->sole();
        $this->assertTrue($row->paid_at->diffInMinutes(now()) < 2);
        $this->assertSame($this->kasir()->id, $row->created_by);
    }

    public function test_tanggal_bayar_disimpan(): void
    {
        $t = $this->makeTransaksi();
        $at = now()->subDays(2)->setTime(14, 30);
        $this->setStatus($t, 'kasir', ['value' => 'sudah dibayar', 'payment_type' => 'Cash', 'paid_at' => $at->format('Y-m-d\TH:i')]);

        $row = Pembayaran::where('transaksi_id', $t->transaction_id)->aktif()->sole();
        $this->assertSame($at->format('Y-m-d H:i'), $row->paid_at->format('Y-m-d H:i'));
        $this->assertTrue($row->created_at->isToday(), 'created_at tetap waktu input');
    }

    public function test_masa_depan_ditolak(): void
    {
        $t = $this->makeTransaksi();
        $this->setStatus($t, 'admin', ['value' => 'sudah dibayar', 'payment_type' => 'Cash', 'paid_at' => now()->addHour()->format('Y-m-d\TH:i')])
            ->assertSessionHas('error', 'Tanggal bayar tidak boleh di masa depan.');
        $this->assertSame('belum dibayar', $t->fresh()->status);
        $this->assertSame(0, Pembayaran::where('transaksi_id', $t->transaction_id)->count());
    }

    public function test_backdate_lebih_7_hari_kasir_ditolak_admin_boleh(): void
    {
        $t = $this->makeTransaksi();
        $old = now()->subDays(10)->format('Y-m-d\TH:i');

        $this->setStatus($t, 'kasir', ['value' => 'sudah dibayar', 'payment_type' => 'Cash', 'paid_at' => $old])
            ->assertSessionHas('error');
        $this->assertSame('belum dibayar', $t->fresh()->status);

        $this->setStatus($t, 'admin', ['value' => 'sudah dibayar', 'payment_type' => 'Cash', 'paid_at' => $old])
            ->assertSessionMissing('error');
        $this->assertSame(substr($old, 0, 10), Pembayaran::where('transaksi_id', $t->transaction_id)->aktif()->sole()->paid_at->toDateString());
    }

    public function test_pelunasan_sebelum_dp_ditolak(): void
    {
        $t = $this->makeTransaksi();
        $this->setStatus($t, 'kasir', ['value' => 'dp', 'dp_amount' => 100000, 'payment_type' => 'Cash', 'paid_at' => now()->subDays(1)->format('Y-m-d\TH:i')]);
        $this->setStatus($t, 'kasir', ['value' => 'sudah dibayar', 'payment_type' => 'Cash', 'paid_at' => now()->subDays(3)->format('Y-m-d\TH:i')])
            ->assertSessionHas('error');
        $this->assertSame('dp', $t->fresh()->status);
        $this->assertSame(['dp'], Pembayaran::where('transaksi_id', $t->transaction_id)->aktif()->pluck('jenis')->all());
    }

    public function test_lunasi_booking_online_tanggal_pelunasan_sebelum_dp_ditolak(): void
    {
        $gateway = $this->makeGateway(['status' => 'dp', 'dp_amount' => 50000]);
        $this->actingAs($this->kasir())->postJson(route('transaksi.gateway.link'), [
            'gateway_id' => $gateway->transaction_id,
            'pelunasan' => 110000,
            'payment_type' => 'Cash',
            'paid_at' => $gateway->updated_at->copy()->subDay()->format('Y-m-d\TH:i'),
        ])->assertStatus(422);
        $this->assertSame(0, Transaksi::where('gateway_id', $gateway->transaction_id)->count());
    }
}
