<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel pembayaran: satu baris = satu uang masuk (DP / pelunasan / penuh)
 * dengan tanggal bayar sendiri (paid_at). Additive only — tidak menyentuh
 * tabel lain selain menambah FK dari tabel baru ini ke transaksi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('transaksi_id')->index();
            $table->decimal('amount', 15, 2);
            $table->enum('jenis', ['dp', 'pelunasan', 'penuh']);
            $table->string('metode', 30);
            $table->dateTime('paid_at')->index();
            $table->unsignedBigInteger('gateway_id')->nullable()->index();
            $table->string('xendit_ref')->nullable();
            $table->enum('source', ['backfill', 'kasir', 'gateway']);
            $table->string('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            // Void: baris tidak dihapus saat status dikembalikan ke "belum dibayar",
            // hanya ditandai dan dikecualikan dari perhitungan pendapatan.
            $table->dateTime('voided_at')->nullable()->index();
            $table->string('void_reason')->nullable();

            $table->timestamps();

            // Pengaman anti-dobel backfill: MySQL tidak punya partial unique index,
            // jadi pakai generated column yang hanya terisi untuk source='backfill'.
            // Baris kasir/gateway bernilai NULL (NULL boleh banyak di unique index).
            $table->string('backfill_key', 40)
                ->storedAs("IF(`source` = 'backfill', CONCAT(`transaksi_id`, '-', `jenis`), NULL)")
                ->nullable();
            $table->unique('backfill_key', 'pembayaran_backfill_key_unique');

            $table->foreign('transaksi_id')
                ->references('transaction_id')->on('transaksi')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
