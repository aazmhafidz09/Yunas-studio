<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Waktu bayar dari Xendit (diisi webhook saat PAID/SETTLED, Asia/Jakarta).
 * Additive & nullable — baris gateway lama sengaja TIDAK di-backfill.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_gateway', function (Blueprint $table) {
            $table->dateTime('paid_at')->nullable()->after('dp_amount');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_gateway', function (Blueprint $table) {
            $table->dropColumn('paid_at');
        });
    }
};
