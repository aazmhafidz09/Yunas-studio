<?php

namespace App\Services;

use App\Models\Gateway;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use Carbon\Carbon;

/**
 * Menjaga tabel `pembayaran` selaras dengan status transaksi.
 *
 * Prinsip:
 * - Kolom lama (status, dp_amount, payment_type) tetap diisi oleh controller seperti biasa;
 *   service ini hanya "merekonsiliasi" baris pembayaran terhadap kolom-kolom itu.
 * - Baris TIDAK PERNAH dihapus. Pembatalan = void (voided_at + void_reason).
 * - Baris backfill/gateway tidak pernah diubah nominalnya; hanya bisa di-void.
 * - Total pembayaran aktif tidak boleh melebihi total_price.
 *
 * Wajib dipanggil di dalam DB transaction (controller yang membuka transaksinya).
 */
class PembayaranService
{
    /**
     * Selaraskan pembayaran dengan status transaksi saat ini.
     *
     *  - 'dp'            : total DP aktif == dp_amount
     *  - 'sudah dibayar' : total aktif == total_price (sisa dicatat sebagai pelunasan/penuh hari ini)
     *  - status lain     : semua baris aktif di-void
     */
    public function sync(Transaksi $transaksi, ?string $paymentType = null): void
    {
        // Kunci baris transaksi agar dua request bersamaan tidak mencatat ganda.
        Transaksi::whereKey($transaksi->getKey())->lockForUpdate()->first();

        $metode = Pembayaran::metodeFromPaymentType($paymentType ?? $transaksi->payment_type);
        $status = $transaksi->status;
        $total = round((float) $transaksi->total_price, 2);

        if ($status === 'dp') {
            $this->voidRows($transaksi, ['pelunasan', 'penuh'], 'status diubah ke dp');
            $this->syncDp($transaksi, round((float) ($transaksi->dp_amount ?? 0), 2), $total, $metode);
            return;
        }

        if ($status === 'sudah dibayar') {
            $this->syncLunas($transaksi, $total, $metode);
            return;
        }

        $this->voidRows($transaksi, null, "status diubah ke {$status}");
    }

    /**
     * Buat transaksi kasir dari booking online yang sudah DP / lunas di gateway.
     * Gateway sudah dikunci (lockForUpdate) oleh pemanggil.
     */
    public function recordFromGateway(Transaksi $transaksi, Gateway $gateway, ?float $pelunasan, ?string $paymentType): void
    {
        $total = round((float) $transaksi->total_price, 2);
        $gatewayPaidAt = $gateway->online_paid_at ?? now();

        if ($gateway->status === 'sudah dibayar') {
            $this->create($transaksi, 'penuh', $total, 'xendit', $gatewayPaidAt, Pembayaran::SOURCE_GATEWAY,
                'lunas via booking online; tanggal dari ' . ($gateway->paid_at ? 'paid_at Xendit' : 'transaksi_gateway.updated_at'), $gateway);
            return;
        }

        $dp = round((float) $gateway->dp_amount, 2);
        if ($dp <= 0) {
            throw new \DomainException('Booking online ini belum punya DP yang tercatat.');
        }
        $this->create($transaksi, 'dp', $dp, 'xendit', $gatewayPaidAt, Pembayaran::SOURCE_GATEWAY,
            'DP booking online; tanggal dari ' . ($gateway->paid_at ? 'paid_at Xendit' : 'transaksi_gateway.updated_at'), $gateway);

        $sisa = round($total - $dp, 2);
        if ($sisa > 0) {
            if ($pelunasan === null || abs($pelunasan - $sisa) >= 0.005) {
                throw new \DomainException('Nominal pelunasan harus sama dengan sisa tagihan Rp' . number_format($sisa, 0, ',', '.') . '.');
            }
            $this->create($transaksi, 'pelunasan', $sisa, Pembayaran::metodeFromPaymentType($paymentType), now(),
                Pembayaran::SOURCE_KASIR, 'pelunasan booking online di kasir');
        }
    }

    // ─────────────────────────────────────────────────────────────────

    private function syncDp(Transaksi $transaksi, float $target, float $total, string $metode): void
    {
        if ($target > $total) {
            throw new \DomainException('Nominal DP tidak boleh melebihi total harga.');
        }

        $rows = $this->activeRows($transaksi);
        $current = round($rows->sum(fn ($r) => (float) $r->amount), 2);
        $diff = round($target - $current, 2);

        if (abs($diff) < 0.005) {
            return;
        }

        if ($target <= 0) {
            $this->voidRows($transaksi, null, 'dp_amount dikosongkan');
            return;
        }

        // Keputusan 4a: satu-satunya baris adalah DP dari kasir -> sesuaikan nominalnya.
        if ($rows->count() === 1 && $rows->first()->jenis === 'dp' && $rows->first()->source === Pembayaran::SOURCE_KASIR) {
            $rows->first()->update(['amount' => $target]);
            return;
        }

        if ($rows->isEmpty() || $diff > 0) {
            $this->create($transaksi, 'dp', $rows->isEmpty() ? $target : $diff, $metode, now(), Pembayaran::SOURCE_KASIR,
                $rows->isEmpty() ? null : 'tambahan DP');
            return;
        }

        // DP diturunkan padahal ada baris backfill/gateway yang tidak boleh diubah nominalnya.
        throw new \DomainException(
            'DP tidak bisa diturunkan di bawah pembayaran yang sudah tercatat (Rp' . number_format($current, 0, ',', '.') . ').'
        );
    }

    private function syncLunas(Transaksi $transaksi, float $total, string $metode): void
    {
        $rows = $this->activeRows($transaksi);
        $current = round($rows->sum(fn ($r) => (float) $r->amount), 2);
        $sisa = round($total - $current, 2);

        if ($sisa > 0) {
            $this->create($transaksi, $current > 0 ? 'pelunasan' : 'penuh', $sisa, $metode, now(), Pembayaran::SOURCE_KASIR);
            return;
        }

        if ($sisa < 0) {
            // Total turun di bawah yang sudah dibayar (mis. diskon ditambah setelah lunas).
            // Koreksi baris pelunasan/penuh terakhir: void lalu buat ulang dengan nominal & tanggal yang sama dikurangi selisih.
            $excess = -$sisa;
            $last = $rows->whereIn('jenis', ['pelunasan', 'penuh'])->sortByDesc('paid_at')->first();
            if ($last && (float) $last->amount - $excess > 0) {
                $this->void($last, 'koreksi: total transaksi turun Rp' . number_format($excess, 0, ',', '.'));
                $this->create($transaksi, $last->jenis, round((float) $last->amount - $excess, 2), $last->metode,
                    $last->paid_at, Pembayaran::SOURCE_KASIR, "koreksi dari pembayaran #{$last->id}", null, $last->gateway_id, $last->xendit_ref);
                return;
            }

            throw new \DomainException(
                'Total transaksi (Rp' . number_format($total, 0, ',', '.') . ') lebih kecil dari pembayaran yang sudah tercatat (Rp'
                . number_format($current, 0, ',', '.') . ').'
            );
        }
    }

    private function activeRows(Transaksi $transaksi)
    {
        return Pembayaran::where('transaksi_id', $transaksi->getKey())->aktif()->lockForUpdate()->get();
    }

    private function voidRows(Transaksi $transaksi, ?array $jenis, string $reason): void
    {
        $rows = $this->activeRows($transaksi);
        if ($jenis !== null) {
            $rows = $rows->whereIn('jenis', $jenis);
        }
        foreach ($rows as $row) {
            $this->void($row, $reason);
        }
    }

    private function void(Pembayaran $row, string $reason): void
    {
        $by = auth()->id() ? ' (user #' . auth()->id() . ')' : '';
        $row->update([
            'voided_at' => now(),
            'void_reason' => mb_substr($reason . $by, 0, 191),
        ]);
    }

    private function create(
        Transaksi $transaksi,
        string $jenis,
        float $amount,
        string $metode,
        $paidAt,
        string $source,
        ?string $note = null,
        ?Gateway $gateway = null,
        ?int $gatewayId = null,
        ?string $xenditRef = null
    ): Pembayaran {
        if ($amount <= 0) {
            throw new \DomainException('Nominal pembayaran harus lebih dari 0.');
        }

        $already = (float) Pembayaran::where('transaksi_id', $transaksi->getKey())->aktif()->sum('amount');
        if (round($already + $amount, 2) > round((float) $transaksi->total_price, 2)) {
            throw new \DomainException('Total pembayaran melebihi total harga transaksi.');
        }

        return Pembayaran::create([
            'transaksi_id' => $transaksi->getKey(),
            'amount' => $amount,
            'jenis' => $jenis,
            'metode' => $metode,
            'paid_at' => $paidAt instanceof Carbon ? $paidAt : Carbon::parse($paidAt),
            'gateway_id' => $gateway?->getKey() ?? $gatewayId,
            'xendit_ref' => $gateway?->order_id ?? $xenditRef,
            'source' => $source,
            'note' => $note,
            'created_by' => auth()->id(),
        ]);
    }
}
