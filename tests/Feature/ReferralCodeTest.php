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

        Schema::create('transaksi', function (Blueprint $table) {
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

    public function test_admin_can_manage_referral_bonuses_and_auto_generate_codes_for_past_customers(): void
    {
        $admin = $this->makeUser(1, 'admin_ref');
        $customer = $this->makeUser(3, '08120000099');
        [, $packet] = $this->makePacket();

        // Customer cannot open admin referral page
        $this->actingAs($customer)
            ->get(route('referrals.index'))
            ->assertStatus(403);

        // Admin adds bonus choices
        $this->actingAs($admin)
            ->post(route('referrals.bonuses.store'), [
                'name' => 'Gratis Tambah Background',
                'description' => '1x tambahan background bebas',
            ])
            ->assertRedirect(route('referrals.index'));

        $this->assertDatabaseHas('referral_bonuses', ['name' => 'Gratis Tambah Background', 'is_active' => true]);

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

        // Admin clicks Generate Otomatis -> automatically creates 1 referral code for Siti Lama
        $this->actingAs($admin)
            ->post(route('referrals.generate'))
            ->assertRedirect(route('referrals.index'));

        $this->assertDatabaseCount('referral_codes', 1);
        $code = ReferralCode::firstOrFail();
        $this->assertEquals('Siti Lama', $code->owner_name);
        $this->assertEquals('6281234567890', $code->owner_phone);
        $this->assertNull($code->expires_at); // berlaku kapan saja

        // Running generate again does not create duplicate unused codes
        $this->actingAs($admin)
            ->post(route('referrals.generate'))
            ->assertRedirect(route('referrals.index'));

        $this->assertDatabaseCount('referral_codes', 1);
    }

    public function test_referral_code_is_single_use_and_works_in_online_booking(): void
    {
        [$product, $packet] = $this->makePacket();

        $bonusBg = ReferralBonus::create([
            'name' => 'Gratis Tambah Background',
            'description' => 'Tambah 1 background',
            'is_active' => true,
        ]);

        $ref = ReferralCode::create([
            'code' => 'YNS-BUDI-1234',
            'owner_name' => 'Budi',
            'owner_phone' => '6281200000001',
            'is_active' => true,
            'is_used' => false,
            'expires_at' => null,
        ]);

        // 1. Validate endpoint returns valid + flexible bonus options
        $this->postJson(route('booking.validate-referral'), ['code' => 'yns-budi-1234'])
            ->assertStatus(200)
            ->assertJson([
                'valid' => true,
                'referral' => ['code' => 'YNS-BUDI-1234'],
            ])
            ->assertJsonPath('bonus_options.0.name', 'Gratis Tambah Background');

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
            'referral_bonus_id' => $bonusBg->id,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $ref->refresh();
        $this->assertTrue($ref->is_used);
        $this->assertEquals('online', $ref->used_channel);
        $this->assertEquals('Andi Berikutnya', $ref->used_by_name);
        $this->assertEquals('Gratis Tambah Background', $ref->redeemed_bonus_name);

        $gw = Gateway::firstOrFail();
        $this->assertEquals('YNS-BUDI-1234', $gw->referral_code_used);
        $this->assertEquals('Gratis Tambah Background', $gw->referral_bonus_name);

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
            'referral_bonus_id' => $bonusBg->id,
        ])->assertStatus(422);
    }

    public function test_referral_code_auto_created_and_redeemable_in_offline_transactions(): void
    {
        $admin = $this->makeUser(1, 'kasir_offline');
        [, $packet] = $this->makePacket();

        $bonus = ReferralBonus::create([
            'name' => 'Gratis 2 Foto Edit Tambahan',
            'is_active' => true,
        ]);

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

        // 2. Offline transaction #2 redeems Rina's referral code with chosen bonus
        $this->actingAs($admin)
            ->post(route('transaksi.store'), [
                'customer_name' => 'Dina Offline',
                'phone_number' => '085600002222',
                'status' => 'belum dibayar',
                'packet_id' => $packet->id,
                'discount' => 0,
                'referral_code' => $rinaCode->code,
                'referral_bonus_id' => $bonus->id,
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
}
