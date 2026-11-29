<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris = satu uang masuk untuk sebuah transaksi.
 * Pendapatan dihitung dari paid_at (bukan transaksi.created_at).
 */
class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    public const JENIS_DP = 'dp';
    public const JENIS_PELUNASAN = 'pelunasan';
    public const JENIS_PENUH = 'penuh';

    public const SOURCE_BACKFILL = 'backfill';
    public const SOURCE_KASIR = 'kasir';
    public const SOURCE_GATEWAY = 'gateway';

    protected $fillable = [
        'transaksi_id',
        'amount',
        'jenis',
        'metode',
        'paid_at',
        'gateway_id',
        'xendit_ref',
        'source',
        'note',
        'created_by',
        'voided_at',
        'void_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id', 'transaction_id');
    }

    /** Hanya baris yang dihitung sebagai pendapatan (belum di-void). */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }

    /**
     * Normalisasi transaksi.payment_type -> pembayaran.metode.
     * 'Cash' -> 'cash', 'Transfer/Qris' -> 'transfer/qris', 'none'/kosong -> 'unknown'.
     */
    public static function metodeFromPaymentType(?string $paymentType): string
    {
        $value = strtolower(trim((string) $paymentType));

        return ($value === '' || $value === 'none') ? 'unknown' : mb_substr($value, 0, 30);
    }
}
