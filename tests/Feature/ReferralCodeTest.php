<?php

namespace Tests\Feature;

use App\Models\Gateway;
use App\Models\Packet;
use App\Models\Product;
use App\Models\ReferralBonus;
use App\Models\ReferralCode;
use App\Models\Role;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReferralCodeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');

        Schema::dropAllTables();

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Role::create(['id' => 1, 'name' => 'Admin']);
        Role::create(['id' => 2, 'name' => 'Kasir']);
        Role::create(['id' => 3, 'name' => 'User']);

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('role_id')->default(3);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('packets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('name');
            $table->integer('price')->default(0);
            $table->integer('duration_minutes')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('additionals', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('price')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('additional_transaksi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaksi_id');
            $table->unsignedBigInteger('additional_id');
            $table->integer('quantity')->default(1);
            $table->integer('price')->default(0);
            $table->timestamps();
        });

        Schema::create('additional_defaults', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('packet_id');
            $table->unsignedBigInteger('additional_id');
            $table->integer('quantity')->default(1);
            $table->timestamps();
        });

        Schema::create('print_sizes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('packet_print_options', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('packet_id');
            $table->unsignedBigInteger('print_size_id');
            $table->integer('quantity')->default(1);
            $table->timestamps();
        });

        Schema::create('booking_additional_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('additional_id');
            $table->integer('quantity')->default(1);
            $table->integer('price')->default(0);
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('referral_bonuses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->string('owner_name', 100)->nullable();
            $table->string('owner_phone', 30)->nullable();
            $table->unsignedBigInteger('source_transaction_id')->nullable();
            $table->unsignedBigInteger('source_gateway_id')->nullable();
            $table->unsignedBigInteger('referral_bonus_id')->nullable();
            $table->string('custom_bonus_label', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_used')->default(false);
            $table->timestamp('used_at')->nullable();
            $table->string('used_channel', 20)->nullable();
            $table->string('used_by_name', 100)->nullable();
            $table->string('used_by_phone', 30)->nullable();
            $table->unsignedBigInteger('used_transaction_id')->nullable();
            $table->unsignedBigInteger('used_gateway_id')->nullable();
            $table->string('redeemed_bonus_name', 255)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('editing_capacities', function (Blueprint $table) {
            $table->id();
            $table->string('date_key')->unique();
            $table->date('date')->nullable();
            $table->integer('capacity')->default(10);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('transaction_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('customer_name');
            $table->string('phone_number')->nullable();
            $table->unsignedBigInteger('packet_id')->nullable();
            $table->string('status')->default('belum dibayar');
            $table->string('process_status')->default('Pelanggan Belum Foto');
            $table->string('edit_selection_status')->nullable();
            $table->timestamp('edit_selection_submitted_at')->nullable();
            $table->timestamp('edit_selection_reviewed_at')->nullable();
            $table->timestamp('editing_queued_at')->nullable();
            $table->timestamp('editing_completed_at')->nullable();
            $table->string('payment_type')->nullable();
            $table->string('receipt_code')->unique();
            $table->integer('total_price')->default(0);
            $table->integer('dp_amount')->nullable();
            $table->integer('discount')->default(0);
            $table->unsignedBigInteger('referral_code_id')->nullable();
            $table->string('referral_code_used', 40)->nullable();
            $table->string('referral_bonus_name', 255)->nullable();
            $table->text('note')->nullable();
            $table->text('url_images')->nullable();
            $table->text('url_photos_result')->nullable();
            $table->text('select_edit_photo')->nullable();
            $table->text('select_print_photo')->nullable();
            $table->string('order_id')->nullable();
            $table->date('session_date')->nullable();
            $table->string('session_time')->nullable();
            $table->timestamps();
        });

        Schema::create('transaksi_gateway', function (Blueprint $table) {
            $table->id('transaction_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('customer_name');
            $table->string('phone_number')->nullable();
            $table->unsignedBigInteger('packet_id')->nullable();
            $table->string('status')->default('belum dibayar');
            $table->string('process_status')->default('Pelanggan Belum Foto');
            $table->string('payment_type')->nullable();
            $table->string('receipt_code')->unique();
            $table->integer('total_price')->default(0);
            $table->integer('dp_amount')->nullable();
            $table->integer('discount')->default(0);
            $table->unsignedBigInteger('referral_code_id')->nullable();
            $table->string('referral_code_used', 40)->nullable();
            $table->string('referral_bonus_name', 255)->nullable();
            $table->text('note')->nullable();
            $table->text('url_images')->nullable();
            $table->text('url_photos_result')->nullable();
            $table->text('select_edit_photo')->nullable();
            $table->text('select_print_photo')->nullable();
            $table->string('order_id')->nullable();
            $table->date('session_date')->nullable();
            $table->string('session_time')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('type')->nullable();
            $table->integer('amount')->default(0);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('expense_category_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->date('date')->nullable();
            $table->timestamps();
        });
    }

    private function makeUser(int $roleId, string $username): User
    {
        return User::create([
            'name' => 'User ' . $username,
            'username' => $username,
            'password' => Hash::make('secret'),
            'is_active' => true,
            'role_id' => $roleId,
        ]);
    }

    private function makePacket(): array
    {
        $product = new Product();
        $product->name = 'Studio Family';
        $product->save();

        $packet = new Packet();
        $packet->product_id = $product->id;
        $packet->name = 'Paket Gold';
        $packet->price = 300000;
        $packet->duration_minutes = 30;
        $packet->is_active = true;
        $packet->save();

        return [$product, $packet];
    }

    public function test_admin_can_create_custom_bonus_referral_codes_without_additionals_and_live_search(): void
    {
        $admin = $this->makeUser(1, 'admin_ref');
        $customer = $this->makeUser(3, '08120000099');
        [, $packet] = $this->makePacket();

        // Customer cannot open admin referral page
        $this->actingAs($customer)
            ->get(route('referrals.index'))
            ->assertStatus(403);

        // Even if additionals exist, /kode-referral has NO coupling to additionals
        \App\Models\Additional::create([
            'name' => 'Add Background Pastel',
            'price' => 50000,
        ]);

        // Create referral code with pure custom bonus
        $this->actingAs($admin)
            ->post(route('referrals.store'), [
                'owner_name' => 'Fajar Custom',
                'owner_phone' => '081211112222',
                'code' => 'YNS-CUST-001',
                'custom_bonus_label' => 'Gratis Background Biru',
            ])
            ->assertRedirect(route('referrals.index'));

        $this->assertDatabaseHas('referral_codes', [
            'code' => 'YNS-CUST-001',
            'custom_bonus_label' => 'Gratis Background Biru',
        ]);

        // Verify /kode-referral does NOT render Additional items or Pilihan Bonus Referral card
        $this->actingAs($admin)
            ->get(route('referrals.index'))
            ->assertStatus(200)
            ->assertSee('Gratis Background Biru')
            ->assertDontSee('Add Background Pastel')
            ->assertDontSee('Kelola Additionals')
            ->assertDontSee('Pilihan Bonus Referral');

        // Past transaction exists without referral code yet
        Transaksi::create([
            'user_id' => $customer->id,
            'customer_name' => 'Siti Lama',
            'phone_number' => '081234567890',
            'packet_id' => $packet->id,
            'status' => 'sudah dibayar',
            'process_status' => 'Selesai',
            'receipt_code' => 'INV/20261101/1',
            'total_price' => 300000,
        ]);

        // Admin clicks Generate Otomatis with custom default bonus -> creates 1 code for Siti Lama
        $this->actingAs($admin)
            ->post(route('referrals.generate'), [
                'default_custom_bonus' => 'Gratis Cetak 4R',
            ])
            ->assertRedirect(route('referrals.index'));

        $this->assertDatabaseCount('referral_codes', 2);
        $code = ReferralCode::where('owner_name', 'Siti Lama')->firstOrFail();
        $this->assertEquals('Siti Lama', $code->owner_name);
        $this->assertEquals('6281234567890', $code->owner_phone);
        $this->assertEquals('Gratis Cetak 4R', $code->custom_bonus_label);
        $this->assertNull($code->expires_at); // berlaku kapan saja

        // Running generate again does not create duplicate unused codes
        $this->actingAs($admin)
            ->post(route('referrals.generate'))
            ->assertRedirect(route('referrals.index'));

        $this->assertDatabaseCount('referral_codes', 2);

        // Live search via AJAX returns filtered JSON payload without full page reload
        $liveRes = $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('referrals.index', ['search' => 'Fajar', 'partial' => 1]))
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        $this->assertStringContainsString('YNS-CUST-001', $liveRes->json('html'));
        $this->assertStringNotContainsString('Siti Lama', $liveRes->json('html'));

        // Live search by custom bonus label also matches
        $bonusRes = $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('referrals.index', ['search' => 'Background Biru', 'partial' => 1]))
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        $this->assertStringContainsString('YNS-CUST-001', $bonusRes->json('html'));

        // Live filter by status=used returns 0 when all codes are still unused
        $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('referrals.index', ['status' => 'used', 'partial' => 1]))
            ->assertStatus(200)
            ->assertJsonPath('total', 0);
    }

    public function test_referral_code_is_single_use_and_works_in_online_booking(): void
    {
        [$product, $packet] = $this->makePacket();

        $ref = ReferralCode::create([
            'code' => 'YNS-BUDI-1234',
            'owner_name' => 'Budi',
            'owner_phone' => '6281200000001',
            'custom_bonus_label' => 'Gratis Tambah Background',
            'is_active' => true,
            'is_used' => false,
            'expires_at' => null,
        ]);

        // 1. Validate endpoint returns valid + custom pinned bonus (no additional bonus_options)
        $this->postJson(route('booking.validate-referral'), ['code' => 'yns-budi-1234'])
            ->assertStatus(200)
            ->assertJson([
                'valid' => true,
                'referral' => [
                    'code' => 'YNS-BUDI-1234',
                    'pinned_bonus' => 'Gratis Tambah Background',
                ],
                'bonus_options' => [],
            ]);

        // 2. Redeem code in online booking (onLocation)
        $tomorrow = Carbon::tomorrow()->toDateString();
        $this->postJson(route('booking.snap-token'), [
            'customer_name' => 'Andi Berikutnya',
            'phone_number' => '081299998888',
            'product_id' => $product->id,
            'packet_id' => $packet->id,
            'session_date' => $tomorrow,
            'session_time' => '10:00',
            'payment_option' => 'onLocation',
            'referral_code' => 'YNS-BUDI-1234',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $ref->refresh();
        $this->assertTrue($ref->is_used);
        $this->assertEquals('online', $ref->used_channel);
        $this->assertEquals('Andi Berikutnya', $ref->used_by_name);
        $this->assertEquals('Gratis Tambah Background', $ref->redeemed_bonus_name);

        $gw = Gateway::firstOrFail();
        $this->assertEquals('YNS-BUDI-1234', $gw->referral_code_used);
        $this->assertEquals('Gratis Tambah Background', $gw->referral_bonus_name);

        // Admin can print invoice for gateway transaction without 404, displaying free referral bonus
        $admin = $this->makeUser(1, 'admin_print_gw');
        $this->actingAs($admin)
            ->get(route('gateway.print-invoice', $gw->transaction_id))
            ->assertStatus(200)
            ->assertSee($gw->receipt_code)
            ->assertSee('Gratis Tambah Background')
            ->assertSee('YNS-BUDI-1234')
            ->assertSee('GRATIS');

        // Andi also automatically got his own new referral code for his next session!
        $this->assertTrue(ReferralCode::where('owner_phone', '6281299998888')->where('is_used', false)->exists());

        // 3. Second attempt to validate or redeem the SAME code fails (1 kali pakai)
        $this->postJson(route('booking.validate-referral'), ['code' => 'YNS-BUDI-1234'])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);

        $this->postJson(route('booking.snap-token'), [
            'customer_name' => 'Pelanggan Ketiga',
            'phone_number' => '081277776666',
            'product_id' => $product->id,
            'packet_id' => $packet->id,
            'session_date' => $tomorrow,
            'session_time' => '11:00',
            'payment_option' => 'onLocation',
            'referral_code' => 'YNS-BUDI-1234',
        ])->assertStatus(422);
    }

    public function test_referral_code_auto_created_and_redeemable_in_offline_transactions(): void
    {
        $admin = $this->makeUser(1, 'kasir_offline');
        [, $packet] = $this->makePacket();

        // 1. Offline transaction #1 automatically generates a referral code for Customer A
        $this->actingAs($admin)
            ->post(route('transaksi.store'), [
                'customer_name' => 'Rina Pertama',
                'phone_number' => '085600001111',
                'status' => 'belum dibayar',
                'packet_id' => $packet->id,
                'discount' => 0,
            ])
            ->assertRedirect(route('transaksi.index'));

        $rinaCode = ReferralCode::where('owner_phone', '6285600001111')->firstOrFail();
        $this->assertFalse($rinaCode->is_used);
        $rinaCode->update(['custom_bonus_label' => 'Gratis 2 Foto Edit Tambahan']);

        // 2. Offline transaction #2 redeems Rina's referral code with its custom bonus
        $this->actingAs($admin)
            ->post(route('transaksi.store'), [
                'customer_name' => 'Dina Offline',
                'phone_number' => '085600002222',
                'status' => 'belum dibayar',
                'packet_id' => $packet->id,
                'discount' => 0,
                'referral_code' => $rinaCode->code,
            ])
            ->assertRedirect(route('transaksi.index'));

        $rinaCode->refresh();
        $this->assertTrue($rinaCode->is_used);
        $this->assertEquals('offline', $rinaCode->used_channel);
        $this->assertEquals('Gratis 2 Foto Edit Tambahan', $rinaCode->redeemed_bonus_name);

        $dinaTrx = Transaksi::where('customer_name', 'Dina Offline')->firstOrFail();
        $this->assertEquals($rinaCode->code, $dinaTrx->referral_code_used);
        $this->assertEquals('Gratis 2 Foto Edit Tambahan', $dinaTrx->referral_bonus_name);

        // 3. Reusing Rina's code offline is rejected
        $this->actingAs($admin)
            ->post(route('transaksi.store'), [
                'customer_name' => 'Eko Gagal',
                'phone_number' => '085600003333',
                'status' => 'belum dibayar',
                'packet_id' => $packet->id,
                'discount' => 0,
                'referral_code' => $rinaCode->code,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('transaksi', ['customer_name' => 'Eko Gagal']);
    }

    public function test_referral_code_without_custom_bonus_does_not_pull_additionals(): void
    {
        [$product, $packet] = $this->makePacket();

        \App\Models\Additional::create([
            'name' => 'Cetak 3R',
            'price' => 20000,
        ]);

        $ref = ReferralCode::create([
            'code' => 'YNS-FLEX-9999',
            'owner_name' => 'Tono',
            'owner_phone' => '6281200000099',
            'is_active' => true,
            'is_used' => false,
        ]);

        // Validate endpoint returns empty bonus_options (no additionals)
        $this->postJson(route('booking.validate-referral'), ['code' => 'YNS-FLEX-9999'])
            ->assertStatus(200)
            ->assertJsonPath('valid', true)
            ->assertJsonPath('bonus_options', []);

        // Redeem online cleanly falls back to Bonus Referral
        $tomorrow = Carbon::tomorrow()->toDateString();
        $this->postJson(route('booking.snap-token'), [
            'customer_name' => 'Nadia Flex',
            'phone_number' => '081233334444',
            'product_id' => $product->id,
            'packet_id' => $packet->id,
            'session_date' => $tomorrow,
            'session_time' => '13:00',
            'payment_option' => 'onLocation',
            'referral_code' => 'YNS-FLEX-9999',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $ref->refresh();
        $this->assertTrue($ref->is_used);
        $this->assertEquals('Bonus Referral', $ref->redeemed_bonus_name);
    }
}
