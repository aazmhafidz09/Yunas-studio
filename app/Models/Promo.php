<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    use HasFactory;

    public const DEFAULT_COLOR = '#34c38f';

    public const MAX_ACTIVE_PROMOS = 5;

    public const PRESET_COLORS = [
        '#34c38f' => 'Hijau',
        '#5b73e8' => 'Biru',
        '#50a5f1' => 'Biru Muda',
        '#f1b44c' => 'Kuning',
        '#f1734f' => 'Oranye',
        '#f46a6a' => 'Merah',
        '#6f42c1' => 'Ungu',
        '#e83e8c' => 'Pink',
        '#2b2e3b' => 'Gelap',
    ];

    protected $table = 'promos';

    protected $fillable = [
        'name',
        'content',
        'color',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function normalizeColor(?string $color): string
    {
        $value = trim((string) $color);
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $value)) {
            return strtolower($value);
        }

        return self::DEFAULT_COLOR;
    }

    public function getButtonColorAttribute(): string
    {
        return self::normalizeColor($this->color);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function shares()
    {
        return $this->hasMany(PromoShare::class, 'promo_id');
    }

    /**
     * Build the WhatsApp message text for a specific transaction.
     */
    public static function buildMessage(string $promoName, string $promoContent, Transaksi $transaksi): string
    {
        $customerName = trim((string) $transaksi->customer_name) ?: 'Pelanggan';
        $productName = $transaksi->packet?->product?->name ?? '-';
        $packetName = $transaksi->packet?->name ?? '-';
        $tanggal = $transaksi->created_at ? $transaksi->created_at->format('d M Y') : '-';
        $nota = $transaksi->receipt_code ?? '-';

        $replacements = [
            '{nama}' => $customerName,
            '{produk}' => $productName,
            '{paket}' => $packetName,
            '{tanggal}' => $tanggal,
            '{nota}' => $nota,
        ];

        $hasNamePlaceholder = str_contains($promoContent, '{nama}');
        $renderedContent = str_replace(array_keys($replacements), array_values($replacements), trim($promoContent));
        $renderedName = str_replace(array_keys($replacements), array_values($replacements), trim($promoName));

        $parts = [];
        if (!$hasNamePlaceholder) {
            $parts[] = "Halo Kak *{$customerName}*";
        }
        if ($renderedName !== '') {
            $parts[] = "*{$renderedName}*";
        }
        if ($renderedContent !== '') {
            $parts[] = $renderedContent;
        }

        return implode("\n\n", $parts);
    }

    /**
     * Normalize Indonesian phone number to 62... format for WhatsApp API.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Build direct WhatsApp share URL for a transaction.
     */
    public static function buildWhatsappUrl(string $promoName, string $promoContent, Transaksi $transaksi): ?string
    {
        $phone = self::normalizePhone($transaksi->phone_number);
        if (!$phone) {
            return null;
        }

        $message = self::buildMessage($promoName, $promoContent, $transaksi);

        return "https://api.whatsapp.com/send?phone={$phone}&text=" . rawurlencode($message);
    }
}
