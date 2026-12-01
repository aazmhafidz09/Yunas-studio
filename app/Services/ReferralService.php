<?php

namespace App\Services;

use App\Models\Gateway;
use App\Models\Promo;
use App\Models\ReferralBonus;
use App\Models\ReferralCode;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ReferralService
{
    public function normalizeCode(?string $code): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim((string) $code)));
    }

    public function normalizePhone(?string $phone): ?string
    {
        return Promo::normalizePhone($phone);
    }

    /**
     * Generate a readable, unique referral code such as YNS-BUDI-48K2.
     */
    public function generateUniqueCode(?string $customerName = null): string
    {
        $cleanName = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $customerName));
        $prefix = substr($cleanName, 0, 4);
        if (strlen($prefix) < 2) {
            $prefix = 'REF';
        }

        $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 4; $i++) {
                $suffix .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $candidate = "YNS-{$prefix}-{$suffix}";
            if (!ReferralCode::where('code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'YNS-' . strtoupper(Str::random(8));
    }

    /**
     * Automatically ensure a customer who made a transaction gets an active 1-time referral code
     * (skips if they already have an unused active code).
     */
    public function ensureCodeForCustomer(array $data): ?ReferralCode
    {
        if (!Schema::hasTable('referral_codes')) {
            return null;
        }

        $ownerName = trim((string) ($data['owner_name'] ?? '')) ?: 'Pelanggan';
        $rawPhone = trim((string) ($data['owner_phone'] ?? ''));
        $normPhone = $this->normalizePhone($rawPhone);
        $ownerUserId = $data['owner_user_id'] ?? null;

        if (!$normPhone && !$ownerUserId) {
            return null;
        }

        $existingQuery = ReferralCode::where('is_used', false)
            ->where('is_active', true);

        $existingQuery->where(function ($q) use ($normPhone, $rawPhone, $ownerUserId) {
            if ($normPhone) {
                $q->where('owner_phone', $normPhone);
                if ($rawPhone !== '' && $rawPhone !== $normPhone) {
                    $q->orWhere('owner_phone', $rawPhone);
                }
            }
            if ($ownerUserId) {
                $q->orWhere('owner_user_id', $ownerUserId);
            }
        });

        $existing = $existingQuery->first();
        if ($existing) {
            return $existing;
        }

        return ReferralCode::create([
            'code' => $this->generateUniqueCode($ownerName),
            'owner_user_id' => $ownerUserId,
            'owner_name' => $ownerName,
            'owner_phone' => $normPhone ?: ($rawPhone ?: null),
            'source_transaction_id' => $data['source_transaction_id'] ?? null,
            'source_gateway_id' => $data['source_gateway_id'] ?? null,
            'referral_bonus_id' => $data['referral_bonus_id'] ?? null,
            'custom_bonus_label' => $data['custom_bonus_label'] ?? null,
            'is_active' => true,
            'is_used' => false,
            'expires_at' => null, // Berlaku kapan saja / tanpa batas waktu
            'created_by' => $data['created_by'] ?? null,
        ]);
    }

    /**
     * Batch-generate referral codes automatically for all existing customers from transaksi & transaksi_gateway
     * who do not yet have an active unused referral code.
     */
    public function generateMissingCodesForPastCustomers(?int $createdBy = null, ?int $defaultBonusId = null): int
    {
        if (!Schema::hasTable('referral_codes')) {
            return 0;
        }

        $existingPhones = ReferralCode::where('is_used', false)
            ->where('is_active', true)
            ->whereNotNull('owner_phone')
            ->pluck('owner_phone')
            ->map(fn ($p) => $this->normalizePhone($p))
            ->filter()
            ->flip()
            ->all();

        $createdCount = 0;

        // 1. Offline / main transactions
        if (Schema::hasTable('transaksi')) {
            $transactions = Transaksi::query()
                ->whereNotNull('phone_number')
                ->where('phone_number', '!=', '')
                ->orderByDesc('created_at')
                ->orderByDesc('transaction_id')
                ->get(['transaction_id', 'user_id', 'customer_name', 'phone_number']);

            foreach ($transactions as $trx) {
                $normPhone = $this->normalizePhone($trx->phone_number);
                if (!$normPhone || isset($existingPhones[$normPhone])) {
                    continue;
                }

                $existingPhones[$normPhone] = true;
                ReferralCode::create([
                    'code' => $this->generateUniqueCode($trx->customer_name),
                    'owner_user_id' => $trx->user_id,
                    'owner_name' => trim((string) $trx->customer_name) ?: 'Pelanggan',
                    'owner_phone' => $normPhone,
                    'source_transaction_id' => $trx->transaction_id,
                    'referral_bonus_id' => $defaultBonusId,
                    'is_active' => true,
                    'is_used' => false,
                    'expires_at' => null,
                    'created_by' => $createdBy,
                ]);
                $createdCount++;
            }
        }

        // 2. Online gateway bookings (non-failed)
        if (Schema::hasTable('transaksi_gateway')) {
            $gateways = Gateway::query()
                ->whereNotIn('status', ['gagal'])
                ->whereNotNull('phone_number')
                ->where('phone_number', '!=', '')
                ->orderByDesc('created_at')
                ->orderByDesc('transaction_id')
                ->get(['transaction_id', 'user_id', 'customer_name', 'phone_number']);

            foreach ($gateways as $gw) {
                $normPhone = $this->normalizePhone($gw->phone_number);
                if (!$normPhone || isset($existingPhones[$normPhone])) {
                    continue;
                }

                $existingPhones[$normPhone] = true;
                ReferralCode::create([
                    'code' => $this->generateUniqueCode($gw->customer_name),
                    'owner_user_id' => $gw->user_id,
                    'owner_name' => trim((string) $gw->customer_name) ?: 'Pelanggan',
                    'owner_phone' => $normPhone,
                    'source_gateway_id' => $gw->transaction_id,
                    'referral_bonus_id' => $defaultBonusId,
                    'is_active' => true,
                    'is_used' => false,
                    'expires_at' => null,
                    'created_by' => $createdBy,
                ]);
                $createdCount++;
            }
        }

        return $createdCount;
    }

    /**
     * Validate a referral code for redemption (used by AJAX check and inside DB transactions).
     *
     * @return array{
     *     valid: bool,
     *     message: string,
     *     referral: ?ReferralCode,
     *     pinned_bonus: ?string,
     *     bonus_options: array<int, array{id: int, name: string, description: ?string}>
     * }
     */
    public function validateCode(?string $rawCode, bool $lockForUpdate = false): array
    {
        if (!Schema::hasTable('referral_codes')) {
            return [
                'valid' => false,
                'message' => 'Fitur kode referral belum siap.',
                'referral' => null,
                'pinned_bonus' => null,
                'bonus_options' => [],
            ];
        }

        $code = $this->normalizeCode($rawCode);
        if ($code === '') {
            return [
                'valid' => false,
                'message' => 'Masukkan kode referral terlebih dahulu.',
                'referral' => null,
                'pinned_bonus' => null,
                'bonus_options' => [],
            ];
        }

        $query = ReferralCode::with('bonus')->where('code', $code);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }
        $referral = $query->first();

        if (!$referral) {
            return [
                'valid' => false,
                'message' => 'Kode referral tidak ditemukan. Periksa kembali penulisan kode.',
                'referral' => null,
                'pinned_bonus' => null,
                'bonus_options' => [],
            ];
        }

        if ($referral->is_used) {
            return [
                'valid' => false,
                'message' => 'Kode referral sudah pernah digunakan (hanya berlaku 1 kali pakai).',
                'referral' => $referral,
                'pinned_bonus' => $referral->pinned_bonus_label,
                'bonus_options' => [],
            ];
        }

        if (!$referral->is_active) {
            return [
                'valid' => false,
                'message' => 'Kode referral ini sedang dinonaktifkan.',
                'referral' => $referral,
                'pinned_bonus' => $referral->pinned_bonus_label,
                'bonus_options' => [],
            ];
        }

        if ($referral->isExpired()) {
            return [
                'valid' => false,
                'message' => 'Kode referral ini sudah melewati batas waktu berlaku.',
                'referral' => $referral,
                'pinned_bonus' => $referral->pinned_bonus_label,
                'bonus_options' => [],
            ];
        }

        $pinnedBonus = $referral->pinned_bonus_label;
        $bonusOptions = [];
        if ($pinnedBonus === null && Schema::hasTable('referral_bonuses')) {
            $bonusOptions = ReferralBonus::where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'name', 'description'])
                ->map(fn ($b) => [
                    'id' => $b->id,
                    'name' => $b->name,
                    'description' => $b->description,
                ])
                ->all();
        }

        return [
            'valid' => true,
            'message' => $pinnedBonus
                ? "Kode referral valid! Bonus: {$pinnedBonus}."
                : 'Kode referral valid! Silakan pilih bonus yang diinginkan.',
            'referral' => $referral,
            'pinned_bonus' => $pinnedBonus,
            'bonus_options' => $bonusOptions,
        ];
    }

    /**
     * Atomically validate and mark a referral code as used (1-time use) inside a DB transaction.
     *
     * @param  array{
     *     channel: string,
     *     used_by_name?: ?string,
     *     used_by_phone?: ?string,
     *     used_transaction_id?: ?int,
     *     used_gateway_id?: ?int,
     *     referral_bonus_id?: ?int,
     *     referral_bonus_name?: ?string
     * } $context
     * @return array{valid: bool, message: string, referral: ?ReferralCode, bonus_name: ?string}
     */
    public function redeemCode(?string $rawCode, array $context): array
    {
        $check = $this->validateCode($rawCode, true);
        if (!$check['valid'] || !$check['referral']) {
            return [
                'valid' => false,
                'message' => $check['message'],
                'referral' => $check['referral'],
                'bonus_name' => null,
            ];
        }

        /** @var ReferralCode $referral */
        $referral = $check['referral'];
        $bonusName = $check['pinned_bonus'];

        if ($bonusName === null) {
            $selectedBonusId = !empty($context['referral_bonus_id']) ? (int) $context['referral_bonus_id'] : null;
            if ($selectedBonusId) {
                $bonus = ReferralBonus::where('id', $selectedBonusId)->where('is_active', true)->first();
                if (!$bonus) {
                    return [
                        'valid' => false,
                        'message' => 'Pilihan bonus referral tidak valid atau sudah tidak aktif.',
                        'referral' => $referral,
                        'bonus_name' => null,
                    ];
                }
                $bonusName = $bonus->name;
            } elseif (!empty(trim((string) ($context['referral_bonus_name'] ?? '')))) {
                $bonusName = trim((string) $context['referral_bonus_name']);
            } elseif (!empty($check['bonus_options'])) {
                $bonusName = $check['bonus_options'][0]['name'];
            } else {
                $bonusName = 'Bonus Referral';
            }
        }

        $referral->update([
            'is_used' => true,
            'used_at' => now(),
            'used_channel' => $context['channel'] ?? 'online',
            'used_by_name' => $context['used_by_name'] ?? null,
            'used_by_phone' => $this->normalizePhone($context['used_by_phone'] ?? null) ?: ($context['used_by_phone'] ?? null),
            'used_transaction_id' => $context['used_transaction_id'] ?? null,
            'used_gateway_id' => $context['used_gateway_id'] ?? null,
            'redeemed_bonus_name' => $bonusName,
        ]);

        return [
            'valid' => true,
            'message' => 'Kode referral berhasil digunakan.',
            'referral' => $referral,
            'bonus_name' => $bonusName,
        ];
    }

    /**
     * Release a redeemed code (e.g. if online payment creation fails or expires before payment).
     */
    public function releaseCode(?int $referralCodeId): void
    {
        if (!$referralCodeId || !Schema::hasTable('referral_codes')) {
            return;
        }

        ReferralCode::where('id', $referralCodeId)->update([
            'is_used' => false,
            'used_at' => null,
            'used_channel' => null,
            'used_by_name' => null,
            'used_by_phone' => null,
            'used_transaction_id' => null,
            'used_gateway_id' => null,
            'redeemed_bonus_name' => null,
        ]);
    }

    /**
     * Build a ready-to-send WhatsApp message link to share a referral code to its owner/customer.
     */
    public function buildWhatsappShareUrl(ReferralCode $referral): ?string
    {
        $phone = $this->normalizePhone($referral->owner_phone);
        if (!$phone) {
            return null;
        }

        $name = trim((string) $referral->owner_name) ?: 'Pelanggan';
        $bonusText = $referral->pinned_bonus_label
            ? "Bonus: *{$referral->pinned_bonus_label}*"
            : 'Bonus: *Bebas pilih bonus menarik* (seperti Gratis Tambah Background, Foto Edit, Cetak, dll.)';

        $message = "Halo Kak *{$name}*! 👋\n\n"
            . "Terima kasih sudah berfoto di *Yunas Studio* 📸✨\n"
            . "Ini dia *Kode Referral* spesial untuk sesi foto selanjutnya:\n\n"
            . "🎟️ Kode Referral: *{$referral->code}*\n"
            . "🎁 {$bonusText}\n"
            . "⏳ Masa berlaku: *Kapan saja (tanpa batas waktu)*\n"
            . "📍 Berlaku untuk: *Booking Online maupun Offline di Studio* (1 kali pakai)\n\n"
            . "Kode ini bisa Kakak pakai sendiri di foto berikutnya atau dibagikan ke teman/keluarga ya 😊\n\n"
            . "Salam hangat,\nYunas Studio";

        return "https://api.whatsapp.com/send?phone={$phone}&text=" . rawurlencode($message);
    }
}
