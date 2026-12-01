<?php

namespace Tests\Feature;

use App\Models\Balance;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Packet;
use App\Models\Product;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExpenseExportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');

        Schema::dropAllTables();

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

        Schema::create('balance', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('description')->nullable();
            $table->timestamps();
        });
        Balance::create(['amount' => 0, 'description' => 'Init']);

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_monthly_default')->default(false);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->integer('number')->default(1);
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('keterangan')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('remaining_amount', 15, 2)->default(0);
            $table->date('expense_date');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('type')->default('expense');
            $table->boolean('is_paid')->default(true);
            $table->string('receipt_image')->nullable();
            $table->boolean('is_monthly_generated')->default(false);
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
            $table->timestamps();
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('transaction_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('customer_name');
            $table->string('phone_number')->nullable();
            $table->unsignedBigInteger('packet_id')->nullable();
            $table->string('status')->default('sudah dibayar');
            $table->string('process_status')->default('Selesai');
            $table->string('receipt_code')->unique();
            $table->integer('total_price')->default(0);
            $table->timestamps();
        });

        Schema::create('transaksi_gateway', function (Blueprint $table) {
            $table->id('transaction_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('customer_name');
            $table->string('phone_number')->nullable();
            $table->unsignedBigInteger('packet_id')->nullable();
            $table->string('status')->default('sudah dibayar');
            $table->string('receipt_code')->unique();
            $table->integer('total_price')->default(0);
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

    private function loadXlsxFromResponse($response)
    {
        $content = $response->streamedContent();
        $tmpFile = tempnam(sys_get_temp_dir(), 'exp_xlsx_');
        file_put_contents($tmpFile, $content);
        $spreadsheet = IOFactory::load($tmpFile);
        @unlink($tmpFile);

        return $spreadsheet;
    }

    public function test_admin_can_export_expenses_daily_monthly_yearly_and_per_customer(): void
    {
        $admin = $this->makeUser(1, 'admin_exp');
        $kasir = $this->makeUser(2, 'kasir_exp');

        // Non-admin is forbidden (consistent with ExpensePolicy)
        $this->actingAs($kasir)
            ->get(route('expenses.export', ['mode' => 'daily', 'date' => '2026-12-01']))
            ->assertStatus(403);

        $catTrx = ExpenseCategory::create(['name' => 'Transaction']);
        $catOps = ExpenseCategory::create(['name' => 'Operasional']);

        $product = Product::create(['name' => 'Studio Family']);
        $packet = Packet::create(['product_id' => $product->id, 'name' => 'Paket Gold', 'price' => 500000]);

        Transaksi::create([
            'customer_name' => 'Budi Santoso',
            'phone_number' => '081234567890',
            'packet_id' => $packet->id,
            'receipt_code' => 'INV/20261201/1',
            'total_price' => 500000,
        ]);

        Transaksi::create([
            'customer_name' => 'Siti Aminah',
            'phone_number' => '085611112222',
            'packet_id' => $packet->id,
            'receipt_code' => 'INV/20261201/2',
            'total_price' => 300000,
        ]);

        // Seed income & expense records
        Expense::create([
            'name' => 'INV/20261201/1',
            'type' => 'income',
            'amount' => 500000,
            'expense_date' => '2026-12-01',
            'category_id' => $catTrx->id,
            'description' => "Billed To:\nName: Budi Santoso\nPhone: 081234567890",
        ]);

        Expense::create([
            'name' => 'INV/20261201/2',
            'type' => 'income',
            'amount' => 300000,
            'expense_date' => '2026-12-01',
            'category_id' => $catTrx->id,
            'description' => "Billed To:\nName: Siti Aminah\nPhone: 085611112222",
        ]);

        Expense::create([
            'name' => 'Listrik Studio',
            'type' => 'expense',
            'amount' => 150000,
            'expense_date' => '2026-12-01',
            'category_id' => $catOps->id,
            'description' => 'Tagihan listrik bulanan',
        ]);

        // 1. Export Per Hari
        $dailyRes = $this->actingAs($admin)
            ->get(route('expenses.export', ['mode' => 'daily', 'date' => '2026-12-01']));
        $dailyRes->assertStatus(200);
        $dailySheet = $this->loadXlsxFromResponse($dailyRes);
        $this->assertEquals(['Detail Harian', 'Per Kategori'], $dailySheet->getSheetNames());
        // Row 5, 6, 7 = 3 items; Row 8 = TOTAL (F8 = 800000 income, G8 = 150000 expense)
        $this->assertEquals(800000, $dailySheet->getSheetByName('Detail Harian')->getCell('F8')->getValue());
        $this->assertEquals(150000, $dailySheet->getSheetByName('Detail Harian')->getCell('G8')->getValue());

        // 2. Export Per Bulan
        $monthlyRes = $this->actingAs($admin)
            ->get(route('expenses.export', ['mode' => 'monthly', 'month' => 12, 'year' => 2026]));
        $monthlyRes->assertStatus(200);
        $monthlySheet = $this->loadXlsxFromResponse($monthlyRes);
        $this->assertEquals(['Rekap Per Hari', 'Detail Bulanan', 'Per Kategori'], $monthlySheet->getSheetNames());
        // 31 days in Dec -> rows 5..35, row 36 = TOTAL BULAN (C36 = 800000, D36 = 150000)
        $this->assertEquals(800000, $monthlySheet->getSheetByName('Rekap Per Hari')->getCell('C36')->getValue());
        $this->assertEquals(150000, $monthlySheet->getSheetByName('Rekap Per Hari')->getCell('D36')->getValue());

        // 3. Export Per Tahun
        $yearlyRes = $this->actingAs($admin)
            ->get(route('expenses.export', ['mode' => 'yearly', 'year' => 2026]));
        $yearlyRes->assertStatus(200);
        $yearlySheet = $this->loadXlsxFromResponse($yearlyRes);
        $this->assertEquals(['Rekap Per Bulan', 'Per Kategori', 'Detail Tahunan'], $yearlySheet->getSheetNames());
        // 12 months -> rows 5..16, row 17 = TOTAL TAHUN 2026
        $this->assertEquals(800000, $yearlySheet->getSheetByName('Rekap Per Bulan')->getCell('C17')->getValue());
        $this->assertEquals(150000, $yearlySheet->getSheetByName('Rekap Per Bulan')->getCell('D17')->getValue());

        // 4a. Export Per Customer (Semua Customer)
        $custAllRes = $this->actingAs($admin)
            ->get(route('expenses.export', ['mode' => 'customer', 'customer_period' => 'all']));
        $custAllRes->assertStatus(200);
        $custAllSheet = $this->loadXlsxFromResponse($custAllRes);
        $this->assertEquals(['Rekap Per Customer', 'Detail Per Customer'], $custAllSheet->getSheetNames());
        $rekap = $custAllSheet->getSheetByName('Rekap Per Customer');
        $this->assertEquals('Budi Santoso', $rekap->getCell('B5')->getValue());
        $this->assertEquals(500000, $rekap->getCell('E5')->getValue());
        $this->assertEquals('Siti Aminah', $rekap->getCell('B6')->getValue());
        $this->assertEquals(800000, $rekap->getCell('E7')->getValue());

        // 4b. Export Per Customer (Filter 1 Customer: Budi)
        $custOneRes = $this->actingAs($admin)
            ->get(route('expenses.export', ['mode' => 'customer', 'customer_period' => 'all', 'customer_query' => 'Budi']));
        $custOneRes->assertStatus(200);
        $custOneSheet = $this->loadXlsxFromResponse($custOneRes);
        $rekapOne = $custOneSheet->getSheetByName('Rekap Per Customer');
        $this->assertEquals('Budi Santoso', $rekapOne->getCell('B5')->getValue());
        $this->assertEquals(500000, $rekapOne->getCell('E6')->getValue());
    }
}
