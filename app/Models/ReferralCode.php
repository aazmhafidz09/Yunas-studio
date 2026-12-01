<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReferralCode extends Model
{
    use HasFactory;

    protected $table = 'referral_codes';

    protected $fillable = [
        'code',
        'owner_user_id',
        'owner_name',
        'owner_phone',
        'source_transaction_id',
        'source_gateway_id',
        'referral_bonus_id',
        'custom_bonus_label',
        'is_active',
        'is_used',
        'used_at',
        'used_channel',
        'used_by_name',
        'used_by_phone',
        'used_transaction_id',
        'used_gateway_id',
        'redeemed_bonus_name',
        'expires_at',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_used' => 'boolean',
        'used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function bonus()
    {
        return $this->belongsTo(ReferralBonus::class, 'referral_bonus_id');
    }

    public function ownerUser()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isRedeemable(): bool
    {
        return $this->is_active && !$this->is_used && !$this->isExpired();
    }

    /**
     * Fixed bonus label if pinned on this code; null means customer/admin can choose from active bonus options.
     */
    public function getPinnedBonusLabelAttribute(): ?string
    {
        if (!empty(trim((string) $this->custom_bonus_label))) {
            return trim((string) $this->custom_bonus_label);
        }

        if ($this->relationLoaded('bonus') ? $this->bonus : $this->bonus()->first()) {
            $bonus = $this->relationLoaded('bonus') ? $this->bonus : $this->bonus()->first();
            return $bonus?->name;
        }

        return null;
    }

    public function getDisplayBonusLabelAttribute(): string
    {
        if ($this->is_used && !empty($this->redeemed_bonus_name)) {
            return $this->redeemed_bonus_name;
        }

        return $this->pinned_bonus_label ?? 'Bonus Referral (Fleksibel)';
    }
}
