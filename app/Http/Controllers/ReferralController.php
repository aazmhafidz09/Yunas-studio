<?php

namespace App\Http\Controllers;

use App\Models\ReferralBonus;
use App\Models\ReferralCode;
use App\Services\ReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function __construct(protected ReferralService $referralService)
    {
    }

    private function authorizeStaff(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->isAdmin() || $user->isKasir()), 403, 'AKSES DITOLAK: Halaman ini hanya untuk admin.');
    }

    /**
     * Public/Staff AJAX endpoint to validate a referral code on /booking (online) or kasir create (offline).
     */
    public function validateCode(Request $request): JsonResponse
    {
        $code = (string) $request->input('code', '');
        $result = $this->referralService->validateCode($code);

        if (!$result['valid']) {
            return response()->json([
                'valid' => false,
                'message' => $result['message'],
            ], 422);
        }

        /** @var ReferralCode $referral */
        $referral = $result['referral'];

        return response()->json([
            'valid' => true,
            'message' => $result['message'],
            'referral' => [
                'id' => $referral->id,
                'code' => $referral->code,
                'owner_name' => $referral->owner_name,
                'pinned_bonus' => $result['pinned_bonus'],
                'expires_at' => $referral->expires_at?->format('d M Y'),
            ],
            'bonus_options' => $result['bonus_options'],
        ]);
    }

    /**
     * Admin page: manage referral codes with custom bonuses.
     */
    public function index(Request $request)
    {
        $this->authorizeStaff();

        $query = ReferralCode::with(['bonus', 'creator']);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('owner_phone', 'like', "%{$search}%")
                    ->orWhere('used_by_name', 'like', "%{$search}%")
                    ->orWhere('used_by_phone', 'like', "%{$search}%")
                    ->orWhere('custom_bonus_label', 'like', "%{$search}%")
                    ->orWhere('redeemed_bonus_name', 'like', "%{$search}%");
            });
        }

        $statusFilter = (string) $request->input('status', '');
        if ($statusFilter === 'available') {
            $query->where('is_used', false)->where('is_active', true);
        } elseif ($statusFilter === 'used') {
            $query->where('is_used', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_used', false)->where('is_active', false);
        }

        $referralCodes = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $hasFilter = $search !== '' || $statusFilter !== '';

        if ($request->ajax() || $request->boolean('partial')) {
            return response()->json([
                'html' => view('admin.referral.partials.table', [
                    'referralCodes' => $referralCodes,
                    'referralService' => $this->referralService,
                    'hasFilter' => $hasFilter,
                ])->render(),
                'total' => $referralCodes->total(),
            ]);
        }

        $stats = [
            'total' => ReferralCode::count(),
            'available' => ReferralCode::where('is_used', false)->where('is_active', true)->count(),
            'used' => ReferralCode::where('is_used', true)->count(),
            'inactive' => ReferralCode::where('is_used', false)->where('is_active', false)->count(),
        ];

        return view('admin.referral.index', [
            'referralCodes' => $referralCodes,
            'stats' => $stats,
            'statusFilter' => $statusFilter,
            'hasFilter' => $hasFilter,
            'referralService' => $this->referralService,
        ]);
    }

    /**
     * Manually create a new referral code with custom bonus (no coupling to additionals).
     */
    public function storeCode(Request $request)
    {
        $this->authorizeStaff();

        $validated = $request->validate([
            'owner_name' => 'required|string|max:100',
            'owner_phone' => 'nullable|string|max:30',
            'code' => 'nullable|string|max:40',
            'referral_bonus_id' => 'nullable|exists:referral_bonuses,id',
            'custom_bonus_label' => 'nullable|string|max:255',
            'expires_at' => 'nullable|date|after:today',
        ], [
            'owner_name.required' => 'Nama pemilik / customer wajib diisi.',
        ]);

        $code = !empty(trim((string) ($validated['code'] ?? '')))
            ? $this->referralService->normalizeCode($validated['code'])
            : $this->referralService->generateUniqueCode($validated['owner_name']);

        if (ReferralCode::where('code', $code)->exists()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', "Kode referral \"{$code}\" sudah terdaftar. Gunakan kode lain atau kosongkan agar dibuat otomatis.");
        }

        $customBonus = trim((string) ($validated['custom_bonus_label'] ?? ''));
        $normPhone = $this->referralService->normalizePhone($validated['owner_phone'] ?? null);

        $referral = ReferralCode::create([
            'code' => $code,
            'owner_name' => trim($validated['owner_name']),
            'owner_phone' => $normPhone ?: (trim((string) ($validated['owner_phone'] ?? '')) ?: null),
            'referral_bonus_id' => $customBonus !== '' ? null : ($validated['referral_bonus_id'] ?? null),
            'custom_bonus_label' => $customBonus !== '' ? $customBonus : null,
            'is_active' => true,
            'is_used' => false,
            'expires_at' => !empty($validated['expires_at']) ? $validated['expires_at'] : null,
            'created_by' => auth()->id(),
        ]);

        return redirect()
            ->route('referrals.index')
            ->with('success', "Kode referral {$referral->code} berhasil dibuat (berlaku 1 kali pakai untuk online & offline).");
    }

    /**
     * Auto-generate referral codes for all past customers from transactions who don't have one yet.
     */
    public function generateFromTransactions(Request $request)
    {
        $this->authorizeStaff();

        $validated = $request->validate([
            'default_bonus_id' => 'nullable|exists:referral_bonuses,id',
            'default_custom_bonus' => 'nullable|string|max:255',
        ]);

        $customBonus = trim((string) ($validated['default_custom_bonus'] ?? ''));

        $created = $this->referralService->generateMissingCodesForPastCustomers(
            auth()->id(),
            $customBonus !== '' ? null : ($validated['default_bonus_id'] ?? null),
            $customBonus !== '' ? $customBonus : null
        );

        $msg = $created > 0
            ? "Berhasil membuat otomatis {$created} kode referral baru untuk customer yang sudah pernah transaksi."
            : 'Semua customer yang sudah pernah transaksi sudah memiliki kode referral aktif.';

        return redirect()
            ->route('referrals.index')
            ->with('success', $msg);
    }

    /**
     * Toggle active/inactive status of an unused referral code.
     */
    public function toggleCode(ReferralCode $referralCode)
    {
        $this->authorizeStaff();

        if ($referralCode->is_used) {
            return redirect()
                ->route('referrals.index')
                ->with('error', 'Kode referral yang sudah dipakai tidak dapat diubah statusnya.');
        }

        $referralCode->update([
            'is_active' => !$referralCode->is_active,
        ]);

        $label = $referralCode->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('referrals.index')
            ->with('success', "Kode referral {$referralCode->code} berhasil {$label}.");
    }

    /**
     * Delete a referral code.
     */
    public function destroyCode(ReferralCode $referralCode)
    {
        $this->authorizeStaff();

        $code = $referralCode->code;
        $referralCode->delete();

        return redirect()
            ->route('referrals.index')
            ->with('success', "Kode referral {$code} berhasil dihapus.");
    }

    /**
     * Add a new bonus option (custom text).
     */
    public function storeBonus(Request $request)
    {
        $this->authorizeStaff();

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Nama bonus referral wajib diisi.',
        ]);

        $name = trim((string) $validated['name']);
        $description = trim((string) ($validated['description'] ?? ''));

        ReferralBonus::create([
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('referrals.index')
            ->with('success', "Pilihan bonus \"{$name}\" berhasil ditambahkan.");
    }

    /**
     * Update an existing bonus option.
     */
    public function updateBonus(Request $request, ReferralBonus $referralBonus)
    {
        $this->authorizeStaff();

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Nama bonus referral wajib diisi.',
        ]);

        $referralBonus->update([
            'name' => trim($validated['name']),
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
        ]);

        return redirect()
            ->route('referrals.index')
            ->with('success', "Pilihan bonus \"{$referralBonus->name}\" berhasil diperbarui.");
    }

    /**
     * Toggle active/inactive status of a bonus option.
     */
    public function toggleBonus(ReferralBonus $referralBonus)
    {
        $this->authorizeStaff();

        $referralBonus->update([
            'is_active' => !$referralBonus->is_active,
        ]);

        return redirect()
            ->route('referrals.index')
            ->with('success', "Status bonus \"{$referralBonus->name}\" berhasil diubah.");
    }

    /**
     * Delete a bonus option.
     */
    public function destroyBonus(ReferralBonus $referralBonus)
    {
        $this->authorizeStaff();

        $name = $referralBonus->name;
        $referralBonus->delete();

        return redirect()
            ->route('referrals.index')
            ->with('success', "Pilihan bonus \"{$name}\" berhasil dihapus.");
    }
}
