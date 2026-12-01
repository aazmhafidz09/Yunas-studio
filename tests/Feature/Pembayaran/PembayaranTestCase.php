<?php

namespace Tests\Feature\Pembayaran;

use App\Models\Balance;
use App\Models\Gateway;
use App\Models\Packet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Basis test pembayaran.
 *
 * PENTING: memakai DatabaseTransactions (setiap test di-ROLLBACK), BUKAN RefreshDatabase.
 * Tidak ada migrate/wipe. Test hanya mau jalan di database `yunas-coba`.
 */
abstract class PembayaranTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDatabaseName() !== 'yunas-coba') {
            $this->fail('Test pembayaran hanya boleh jalan di database yunas-coba (sekarang: ' . DB::getDatabaseName() . ').');
        }
    }

    protected function admin(): User
    {
        return User::where('role_id', 1)->firstOrFail();
    }

    protected function kasir(): User
    {
        return User::where('role_id', 2)->firstOrFail();
    }

    protected function balance(): float
    {
        return (float) Balance::first()->amount;
    }

    protected function packet(): Packet
    {
        return Packet::where('is_active', 1)->where('price', '>', 200000)->orderBy('id')->firstOrFail();
    }

    protected function makeGateway(array $attrs = []): Gateway
    {
        $code = 'TESTGW-' . Str::upper(Str::random(8));

        return Gateway::create(array_merge([
            'customer_name' => 'QA Gateway',
            'phone_number' => '0899' . random_int(10000000, 99999999),
            'packet_id' => $this->packet()->id,
            'status' => 'belum dibayar',
            'process_status' => 'Pelanggan Belum Foto',
            'payment_type' => 'none',
            'receipt_code' => $code,
            'order_id' => $code,
            'total_price' => 160000,
            'dp_amount' => 0,
            'discount' => 0,
            'session_date' => now()->addDays(3)->toDateString(),
            'session_time' => '10:00:00',
        ], $attrs));
    }

    protected function webhook(Gateway $gateway, float $paidAmount, ?string $paidAt = null)
    {
        return $this->withHeaders(['x-callback-token' => config('xendit.callback_token')])
            ->postJson(route('payment.webhook'), array_filter([
                'external_id' => $gateway->order_id,
                'status' => 'PAID',
                'payment_method' => 'QRIS',
                'paid_amount' => $paidAmount,
                'paid_at' => $paidAt,
            ], fn ($v) => $v !== null));
    }
}
