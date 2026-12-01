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

    /**
     * Pilihan transaksi.payment_type untuk input manual (kasir/admin).
     * Satu-satunya daftar yang dipakai validasi, dropdown, dan form.
     */
    public const PAYMENT_TYPES = [
        'Cash' => 'Cash',
        'Transfer/Qris' => 'Transfer/Qris',
    ];

    /** Nilai pembayaran.metode (selalu lowercase) => label tampilan. */
    public const METODE_LABELS = [
        'cash' => 'Cash',
        'transfer/qris' => 'Transfer/Qris',
        'xendit' => 'Xendit',
        'unknown' => 'Tidak diketahui',
    ];

    /** Alias nilai lama/variasi payment_type -> metode baku. */
    private const METODE_ALIASES = [
        'cash' => 'cash',
        'tunai' => 'cash',
        'transfer/qris' => 'transfer/qris',
        'transfer' => 'transfer/qris',
        'qris' => 'transfer/qris',
        'xendit' => 'xendit',
    ];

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
     * 'Cash' -> 'cash', 'Transfer/Qris' | 'Transfer' | 'QRIS' -> 'transfer/qris', 'none'/kosong -> 'unknown'.
     */
    public static function metodeFromPaymentType(?string $paymentType): string
    {
        $value = strtolower(trim((string) $paymentType));
        if ($value === '' || $value === 'none') {
            return 'unknown';
        }

        return self::METODE_ALIASES[$value] ?? mb_substr($value, 0, 30);
    }

    /** Label tampilan untuk metode (juga menerima nilai payment_type mentah). */
    public static function metodeLabel(?string $metode): string
    {
        $key = self::metodeFromPaymentType($metode);

        return self::METODE_LABELS[$key] ?? ucwords($key);
    }

    /** Pembayaran dicatat (created_at) di hari yang berbeda dengan tanggal bayarnya. */
    public function getDiinputTelatAttribute(): bool
    {
        return $this->created_at && $this->paid_at
            && $this->created_at->toDateString() !== $this->paid_at->toDateString();
    }
}
