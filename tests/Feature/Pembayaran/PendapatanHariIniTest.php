<?php

namespace Tests\Feature\Pembayaran;

use App\Models\Pembayaran;
use App\Models\Transaksi;

/**
 * Bagian D: rincian kartu "Pendapatan Hari Ini" dan normalisasi metode.
 */
class PendapatanHariIniTest extends PembayaranTestCase
{
    public function test_metode_dinormalisasi(): void
    {
        $this->assertSame('cash', Pembayaran::metodeFromPaymentType('Cash'));
        $this->assertSame('transfer/qris', Pembayaran::metodeFromPaymentType('Transfer/Qris'));
        $this->assertSame('transfer/qris', Pembayaran::metodeFromPaymentType('QRIS'));
        $this->assertSame('unknown', Pembayaran::metodeFromPaymentType('none'));
        $this->assertSame('Transfer/Qris', Pembayaran::metodeLabel('transfer/qris'));
    }

    public function test_modal_rincian_dan_diinput_telat(): void
    {
        $kasir = $this->kasir();
        $make = function (string $name) use ($kasir) {
            $phone = '0897' . random_int(10000000, 99999999);
            $this->actingAs($kasir)->post(route('transaksi.store'), [
                'customer_name' => $name, 'phone_number' => $phone, 'packet_id' => $this->packet()->id,
                'status' => 'belum dibayar', 'note' => '',
            ]);
            return Transaksi::where('phone_number', $phone)->firstOrFail();
        };
        $today = $make('QA HARI INI');
        $late = $make('QA TELAT');

        $this->actingAs($kasir)->put(route('transaksi.update-status', $today->transaction_id), [
            'field' => 'status', 'value' => 'sudah dibayar', 'payment_type' => 'Transfer/Qris', 'paid_at' => now()->format('Y-m-d\TH:i'),
        ]);
        $this->actingAs($kasir)->put(route('transaksi.update-status', $late->transaction_id), [
            'field' => 'status', 'value' => 'sudah dibayar', 'payment_type' => 'Cash', 'paid_at' => now()->subDays(2)->format('Y-m-d\TH:i'),
        ]);

        $response = $this->actingAs($kasir)->get(route('transaksi.index'));
        $response->assertOk();
        $list = $response->viewData('todayPaymentsList');
        $lateList = $response->viewData('todayLateInputs');

        $this->assertTrue($list->pluck('transaksi.customer_name')->contains('QA HARI INI'));
        $this->assertFalse($list->pluck('transaksi.customer_name')->contains('QA TELAT'));
        $this->assertSame(['QA TELAT'], $lateList->pluck('transaksi.customer_name')->all());
        $this->assertTrue($lateList->first()->diinput_telat);
        $this->assertEqualsWithDelta($response->viewData('todayRevenue'), $list->sum('amount'), 0.01);
        $response->assertSee('todayPaymentsModal', false)->assertSee('diinput telat');
    }
}
