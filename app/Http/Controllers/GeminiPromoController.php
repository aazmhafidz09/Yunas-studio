<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class GeminiPromoController extends Controller
{
    public const KEY_API = 'gemini_api_key';
    public const KEY_MODEL = 'gemini_model';
    public const KEY_MODELS = 'gemini_models';
    public const KEY_BLOCKED = 'gemini_blocked_models';

    /** Models that usually have free-tier quota, in order of preference. */
    private const FREE_TIER_PREFERENCE = [
        'gemini-2.5-flash',
        'gemini-2.5-flash-lite',
        'gemini-flash-latest',
        'gemini-flash-lite-latest',
        'gemini-2.0-flash',
        'gemini-2.0-flash-lite',
    ];
    public const DEFAULT_MODEL = 'gemini-2.5-flash';
    private const API_BASE = 'https://generativelanguage.googleapis.com/v1beta';

    private function authorizeStaff(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->isAdmin() || $user->isKasir()), 403, 'AKSES DITOLAK: Halaman ini hanya untuk admin.');
    }

    public static function currentModel(): string
    {
        return AppSetting::getValue(self::KEY_MODEL) ?: self::DEFAULT_MODEL;
    }

    public static function maskedKey(): ?string
    {
        $key = AppSetting::getSecret(self::KEY_API);
        if (!$key) {
            return null;
        }

        return substr($key, 0, 4) . str_repeat('•', 8) . substr($key, -4);
    }

    /**
     * Save (or replace) the Gemini API key and model.
     */
    public function saveSettings(Request $request)
    {
        $this->authorizeStaff();

        $validated = $request->validate([
            'api_key' => ['nullable', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9.\-_]+$/'],
        ]);

        $apiKey = trim((string) ($validated['api_key'] ?? ''));

        if ($apiKey === '' && !AppSetting::getSecret(self::KEY_API)) {
            return response()->json(['message' => 'API key wajib diisi.'], 422);
        }

        $models = null;
        if ($apiKey !== '') {
            $result = $this->fetchModels($apiKey);
            if (!$result['ok'] && ($result['status'] ?? null) !== null && $result['status'] < 500) {
                return response()->json(['message' => $result['message']], 422);
            }
            AppSetting::setSecret(self::KEY_API, $apiKey);
            AppSetting::setValue(self::KEY_BLOCKED, null);
            if ($result['ok']) {
                $models = $result['models'];
                AppSetting::setValue(self::KEY_MODELS, json_encode($models));
            }
        }

        $model = $validated['model'];
        $known = collect($models ?? self::cachedModels())->pluck('id');
        if ($known->isNotEmpty() && !$known->contains($model)) {
            $model = $known->contains(self::DEFAULT_MODEL) ? self::DEFAULT_MODEL : $known->first();
        }
        AppSetting::setValue(self::KEY_MODEL, $model);

        return response()->json([
            'message' => 'Pengaturan Gemini berhasil disimpan.',
            'masked_key' => self::maskedKey(),
            'model' => self::currentModel(),
            'models' => $models ?? self::cachedModels(),
        ]);
    }

    /**
     * Models previously detected for the saved key (cached in settings).
     */
    public static function cachedModels(): array
    {
        $raw = AppSetting::getValue(self::KEY_MODELS);
        $list = $raw ? json_decode($raw, true) : null;

        return is_array($list) ? $list : [];
    }

    /**
     * Fetch Gemini models that support generateContent for an API key.
     *
     * @return array{ok: bool, models?: array, message?: string, status?: int}
     */
    private function fetchModels(string $apiKey): array
    {
        try {
            $response = Http::timeout(20)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->get(self::API_BASE . '/models', ['pageSize' => 1000]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Gagal menghubungi Gemini: ' . $e->getMessage()];
        }

        if ($response->failed()) {
            return [
                'ok' => false,
                'status' => $response->status(),
                'message' => 'API key tidak valid / ditolak: ' . ($response->json('error.message') ?: 'HTTP ' . $response->status()),
            ];
        }

        $models = collect($response->json('models') ?? [])
            ->filter(fn ($m) => in_array('generateContent', $m['supportedGenerationMethods'] ?? [], true))
            ->map(fn ($m) => [
                'id' => preg_replace('#^models/#', '', $m['name'] ?? ''),
                'name' => $m['displayName'] ?? preg_replace('#^models/#', '', $m['name'] ?? ''),
            ])
            ->filter(function ($m) {
                $id = strtolower($m['id']);
                // Keep text-generation Gemini models; skip embedding/image/tts/audio/etc.
                return str_starts_with($id, 'gemini')
                    && !preg_match('/(embedding|image|tts|audio|live|vision|robotics|computer-use|native)/', $id);
            })
            ->unique('id')
            ->sortByDesc('id', SORT_NATURAL)
            ->values()
            ->all();

        return ['ok' => true, 'models' => $models];
    }

    /**
     * Detect available models for the typed key (or the saved key if none typed).
     */
    public function listModels(Request $request)
    {
        $this->authorizeStaff();

        $request->validate(['api_key' => ['nullable', 'string', 'max:255']]);

        $typedKey = trim((string) $request->input('api_key', ''));
        $apiKey = $typedKey !== '' ? $typedKey : AppSetting::getSecret(self::KEY_API);

        if (!$apiKey) {
            return response()->json(['message' => 'Masukkan API key terlebih dahulu.'], 422);
        }

        $result = $this->fetchModels($apiKey);
        if (!$result['ok']) {
            return response()->json(['message' => $result['message']], 422);
        }

        if (empty($result['models'])) {
            return response()->json(['message' => 'Tidak ada model Gemini yang tersedia untuk API key ini.'], 422);
        }

        // Only cache when the list belongs to the saved key.
        if ($typedKey === '') {
            AppSetting::setValue(self::KEY_MODELS, json_encode($result['models']));
        }

        $blocked = self::blockedModels();
        $models = array_map(fn ($m) => $m + ['blocked' => in_array($m['id'], $blocked, true)], $result['models']);

        return response()->json([
            'models' => $models,
            'current' => self::currentModel(),
        ]);
    }

    /**
     * Models that returned "limit: 0" (no quota on this key's plan).
     */
    public static function blockedModels(): array
    {
        $raw = AppSetting::getValue(self::KEY_BLOCKED);
        $list = $raw ? json_decode($raw, true) : null;

        return is_array($list) ? $list : [];
    }

    private static function blockModel(string $model): void
    {
        $list = self::blockedModels();
        if (!in_array($model, $list, true)) {
            $list[] = $model;
            AppSetting::setValue(self::KEY_BLOCKED, json_encode($list));
        }
    }

    /**
     * Order of models to try: selected model first (unless known to have no quota),
     * then free-tier friendly models, then other stable flash models.
     */
    private function modelCandidates(string $selected): array
    {
        $ids = collect(self::cachedModels())->pluck('id');
        $blocked = self::blockedModels();

        $preferred = collect(self::FREE_TIER_PREFERENCE)
            ->filter(fn ($id) => $ids->isEmpty() || $ids->contains($id));

        $otherFlash = $ids
            ->filter(fn ($id) => str_contains($id, 'flash') && !str_contains($id, 'preview') && !str_contains($id, 'exp'));

        return collect([$selected])
            ->merge($preferred)
            ->merge($otherFlash)
            ->unique()
            ->reject(fn ($id) => in_array($id, $blocked, true) && $id !== $selected)
            ->take(6)
            ->values()
            ->all();
    }

    public function deleteKey()
    {
        $this->authorizeStaff();

        AppSetting::setSecret(self::KEY_API, null);
        AppSetting::setValue(self::KEY_MODELS, null);
        AppSetting::setValue(self::KEY_BLOCKED, null);

        return response()->json(['message' => 'API key Gemini dihapus.']);
    }

    /**
     * Generate promo content with Gemini.
     */
    public function generate(Request $request)
    {
        $this->authorizeStaff();

        $validated = $request->validate([
            'promo_name' => ['nullable', 'string', 'max:255'],
            'instruction' => ['nullable', 'string', 'max:2000'],
            'tone' => ['nullable', 'string', 'max:50'],
        ]);

        $apiKey = AppSetting::getSecret(self::KEY_API);
        if (!$apiKey) {
            return response()->json(['message' => 'API key Gemini belum diatur. Silakan set API key terlebih dahulu.', 'need_key' => true], 422);
        }

        $promoName = trim((string) ($validated['promo_name'] ?? ''));
        $instruction = trim((string) ($validated['instruction'] ?? ''));
        $tone = trim((string) ($validated['tone'] ?? 'ramah'));

        if ($promoName === '' && $instruction === '') {
            return response()->json(['message' => 'Isi Nama Promo atau deskripsi promo terlebih dahulu.'], 422);
        }

        $prompt = "Kamu adalah copywriter untuk Yunas Studio, sebuah studio foto. "
            . "Buatkan isi pesan promo WhatsApp dalam Bahasa Indonesia dengan gaya {$tone}.\n\n"
            . ($promoName !== '' ? "Nama promo: {$promoName}\n" : '')
            . ($instruction !== '' ? "Detail/arahan promo: {$instruction}\n" : '')
            . "\nAturan:\n"
            . "- Awali dengan sapaan \"Halo Kak {nama}!\" (tulis {nama} persis apa adanya, itu placeholder).\n"
            . "- Placeholder lain yang boleh dipakai bila relevan: {produk}, {paket}, {tanggal}, {nota}. Jangan membuat placeholder lain.\n"
            . "- Gunakan format WhatsApp: *tebal*, _miring_. Jangan gunakan markdown lain (tanpa #, tanpa **).\n"
            . "- Boleh memakai emoji secukupnya.\n"
            . "- Maksimal sekitar 120 kata, ringkas dan menarik, akhiri dengan ajakan booking.\n"
            . "- Jangan mengarang harga/tanggal yang tidak disebutkan di arahan.\n"
            . "- Keluarkan HANYA isi pesan, tanpa penjelasan atau pembuka tambahan.";

        $payload = [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature' => 0.9,
                'maxOutputTokens' => 2048,
            ],
        ];

        $selected = self::currentModel();
        $response = null;
        $usedModel = $selected;
        $lastError = null;
        $noQuotaModels = [];
        $exhaustedModels = [];

        foreach ($this->modelCandidates($selected) as $model) {
            try {
                $response = Http::timeout(45)
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->post(self::API_BASE . "/models/{$model}:generateContent", $payload);
            } catch (\Throwable $e) {
                $lastError = 'Gagal menghubungi Gemini: ' . $e->getMessage();
                $response = null;
                continue;
            }

            $usedModel = $model;
            $status = $response->status();
            $errorMsg = (string) ($response->json('error.message') ?? '');

            if ($status === 429) {
                if (preg_match('/limit:\s*0\b/', $errorMsg)) {
                    // Model not available on this key's plan → never try again.
                    self::blockModel($model);
                    $noQuotaModels[] = $model;
                } else {
                    $exhaustedModels[] = $model;
                }
                $lastError = "({$status}) {$model}: " . strtok($errorMsg, "\n");
                continue;
            }

            // Overloaded / server error / model missing → try next model.
            if (in_array($status, [404, 500, 503], true)) {
                $lastError = "({$status}) {$model}: " . strtok($errorMsg ?: 'HTTP ' . $status, "\n");
                continue;
            }

            break;
        }

        if (!$response) {
            return response()->json(['message' => $lastError ?: 'Gagal menghubungi Gemini.'], 502);
        }

        if ($response->failed()) {
            $error = $response->json('error.message') ?: 'Terjadi kesalahan pada Gemini API.';
            $status = $response->status();
            $needKey = in_array($status, [400, 401, 403], true) && str_contains(strtolower($error), 'api key');

            if (in_array($status, [404, 429, 500, 503], true)) {
                $lines = ['Gagal membuat promo dengan AI.'];
                if ($noQuotaModels) {
                    $lines[] = '• Tidak ada kuota (free tier) untuk: ' . implode(', ', $noQuotaModels) . '. Model ini butuh billing aktif di Google AI Studio.';
                }
                if ($exhaustedModels) {
                    $lines[] = '• Kuota sudah habis untuk: ' . implode(', ', $exhaustedModels) . '. Tunggu reset kuota (harian/per menit).';
                }
                $lines[] = 'Coba lagi nanti, pilih model lain (mis. gemini-2.5-flash / gemini-2.5-flash-lite), atau aktifkan billing di https://aistudio.google.com.';
                $message = implode("\n", $lines);
            } else {
                $message = "Gemini API error ({$status}) pada model {$usedModel}: {$error}";
            }

            return response()->json([
                'message' => $message,
                'need_key' => $needKey,
            ], 422);
        }

        // Selected model has no quota but another one works → switch to it permanently.
        $switched = false;
        if ($usedModel !== $selected && in_array($selected, $noQuotaModels, true)) {
            AppSetting::setValue(self::KEY_MODEL, $usedModel);
            $switched = true;
        }

        $parts = $response->json('candidates.0.content.parts') ?? [];
        $text = trim(collect($parts)->pluck('text')->filter()->implode(''));

        if ($text === '') {
            $reason = $response->json('candidates.0.finishReason') ?? $response->json('promptFeedback.blockReason') ?? 'tidak diketahui';

            return response()->json(['message' => "Gemini tidak menghasilkan teks (alasan: {$reason}). Coba ubah arahan."], 422);
        }

        return response()->json([
            'content' => mb_substr($text, 0, 5000),
            'model' => $usedModel,
            'fallback' => $usedModel !== $selected,
            'switched' => $switched,
        ]);
    }
}
