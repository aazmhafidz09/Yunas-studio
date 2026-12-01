<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gateway extends Model
{
    use HasFactory;

    protected $table = 'transaksi_gateway';
    protected $primaryKey = 'transaction_id';

    protected $fillable = [
        'user_id',
        'customer_name',
        'phone_number',
        'packet_id',
        'status',
        'process_status',
        'payment_type',
        'receipt_code',
        'total_price',
        'dp_amount',
        'discount',
        'referral_code_id',
        'referral_code_used',
        'referral_bonus_name',
        'note',
        'url_images',
        'url_photos_result',
        'select_edit_photo',
        'select_print_photo',
        'order_id',
        'session_date',
        'session_time',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    /** Status yang tidak bisa dilunasi dari kasir sebelum ditinjau admin di Payment Gateway. */
    public const STATUS_NOT_PAYABLE = ['perlu_review'];

    /** Nominal yang sudah dibayar online (DP / lunas). 0 jika belum ada pembayaran online. */
    public function getOnlinePaidAmountAttribute(): float
    {
        if ($this->status === 'sudah dibayar') {
            return (float) $this->total_price;
        }
        if ($this->status === 'dp' && (float) $this->dp_amount > 0) {
            return (float) $this->dp_amount;
        }
        return 0.0;
    }

    /**
     * Waktu uang online masuk: paid_at dari webhook Xendit; data lama (sebelum
     * kolom paid_at ada) fallback ke updated_at.
     */
    public function getOnlinePaidAtAttribute()
    {
        return $this->paid_at ?? $this->updated_at ?? $this->created_at;
    }

    /**
     * Catatan yang ditulis pelanggan saat booking online.
     * Kolom `note` juga memuat info sistem ("Booking online — ..."),
     * jadi hanya bagian setelah "Catatan pelanggan:" yang diambil.
     * Catatan yang diinput manual oleh admin ditampilkan apa adanya.
     */
    public function getCustomerNoteAttribute(): ?string
    {
        $note = trim((string) $this->note);
        if ($note === '') {
            return null;
        }

        $marker = 'Catatan pelanggan:';
        $pos = mb_strpos($note, $marker);
        if ($pos !== false) {
            $text = trim(mb_substr($note, $pos + mb_strlen($marker)));
            return $text !== '' ? $text : null;
        }

        return str_starts_with($note, 'Booking online') ? null : $note;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function packet()
    {
        return $this->belongsTo(Packet::class);
    }

    public function additionals()
    {
        return $this->belongsToMany(Additional::class, 'additional_transaksi', 'transaksi_id', 'additional_id')
            ->withPivot('quantity', 'price')
            ->withTimestamps();
    }

    public function additionalRequests()
    {
        return $this->hasMany(BookingAdditionalRequest::class, 'transaction_id', 'transaction_id');
    }

    public function selectedPhotos()
    {
        return $this->hasMany(SelectedPhoto::class, 'transaction_id', 'transaction_id');
    }

    /**
     * Get all of the selected prints for the transaction.
     */
    public function selectedPrints()
    {
        return $this->hasMany(SelectedPrint::class, 'transaction_id', 'transaction_id');
    }

    /**
     * Check if the transaction has any items that require printing.
     *
     * @return bool
     */
    public function hasPrintableItems(): bool
    {
        if ($this->packet && $this->packet->printOptions()->exists()) {
            return true;
        }

        $hasPrintAdditional = $this->additionals()->where('name', 'LIKE', '%Cetak%')->exists();
        if ($hasPrintAdditional) {
            return true;
        }

        return false;
    }
}