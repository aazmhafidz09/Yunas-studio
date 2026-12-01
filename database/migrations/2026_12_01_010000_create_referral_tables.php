<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('referral_bonuses')) {
            Schema::create('referral_bonuses', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            DB::table('referral_bonuses')->insert([
                [
                    'name' => 'Gratis Tambah Background',
                    'description' => 'Bonus tambahan 1 pilihan background studio saat sesi foto.',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Gratis 2 Foto Edit Tambahan',
                    'description' => 'Bonus tambahan 2 file foto retouch/edit pilihan pelanggan.',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Gratis Cetak Foto 4R',
                    'description' => 'Bonus cetak foto ukuran 4R dari hasil sesi foto.',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Gratis Tambah 1 Orang',
                    'description' => 'Bonus tambahan 1 peserta dalam sesi foto tanpa biaya ekstra.',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (!Schema::hasTable('referral_codes')) {
            Schema::create('referral_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->unsignedBigInteger('owner_user_id')->nullable();
                $table->string('owner_name', 100)->nullable();
                $table->string('owner_phone', 30)->nullable()->index();
                $table->unsignedBigInteger('source_transaction_id')->nullable();
                $table->unsignedBigInteger('source_gateway_id')->nullable();
                $table->unsignedBigInteger('referral_bonus_id')->nullable();
                $table->string('custom_bonus_label', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_used')->default(false)->index();
                $table->timestamp('used_at')->nullable();
                $table->string('used_channel', 20)->nullable(); // online | offline
                $table->string('used_by_name', 100)->nullable();
                $table->string('used_by_phone', 30)->nullable();
                $table->unsignedBigInteger('used_transaction_id')->nullable();
                $table->unsignedBigInteger('used_gateway_id')->nullable();
                $table->string('redeemed_bonus_name', 255)->nullable();
                $table->timestamp('expires_at')->nullable(); // null = berlaku kapan saja / tanpa batas waktu
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('referral_bonus_id')
                    ->references('id')
                    ->on('referral_bonuses')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('transaksi')) {
            Schema::table('transaksi', function (Blueprint $table) {
                if (!Schema::hasColumn('transaksi', 'referral_code_id')) {
                    $table->unsignedBigInteger('referral_code_id')->nullable()->after('discount');
                }
                if (!Schema::hasColumn('transaksi', 'referral_code_used')) {
                    $table->string('referral_code_used', 40)->nullable()->after('referral_code_id');
                }
                if (!Schema::hasColumn('transaksi', 'referral_bonus_name')) {
                    $table->string('referral_bonus_name', 255)->nullable()->after('referral_code_used');
                }
            });
        }

        if (Schema::hasTable('transaksi_gateway')) {
            Schema::table('transaksi_gateway', function (Blueprint $table) {
                if (!Schema::hasColumn('transaksi_gateway', 'referral_code_id')) {
                    $table->unsignedBigInteger('referral_code_id')->nullable()->after('discount');
                }
                if (!Schema::hasColumn('transaksi_gateway', 'referral_code_used')) {
                    $table->string('referral_code_used', 40)->nullable()->after('referral_code_id');
                }
                if (!Schema::hasColumn('transaksi_gateway', 'referral_bonus_name')) {
                    $table->string('referral_bonus_name', 255)->nullable()->after('referral_code_used');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transaksi')) {
            Schema::table('transaksi', function (Blueprint $table) {
                foreach (['referral_bonus_name', 'referral_code_used', 'referral_code_id'] as $col) {
                    if (Schema::hasColumn('transaksi', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('transaksi_gateway')) {
            Schema::table('transaksi_gateway', function (Blueprint $table) {
                foreach (['referral_bonus_name', 'referral_code_used', 'referral_code_id'] as $col) {
                    if (Schema::hasColumn('transaksi_gateway', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('referral_codes');
        Schema::dropIfExists('referral_bonuses');
    }
};
