<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tautan transaksi kasir -> booking online (transaksi_gateway.transaction_id).
 * Unique: satu booking gateway hanya boleh tertaut ke satu transaksi.
 * Sengaja tanpa FK agar tabel transaksi_gateway tidak tersentuh sama sekali.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->unsignedBigInteger('gateway_id')->nullable()->unique()->after('order_id');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropUnique(['gateway_id']);
            $table->dropColumn('gateway_id');
        });
    }
};
