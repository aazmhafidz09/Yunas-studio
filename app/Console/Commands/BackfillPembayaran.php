<?php

namespace App\Console\Commands;

use App\Models\Pembayaran;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Backfill tabel `pembayaran` dari data lama di `transaksi` + `expenses`.
 *
 * - Default DRY-RUN: tidak menulis apa pun, hanya laporan + validasi di memori.
 * - Menulis hanya dengan --execute (dan tanpa --dry-run).
 * - Idempoten: baris backfill yang sudah ada (unique backfill_key) dilewati.
 * - Seluruh insert di dalam satu DB::transaction; validasi gagal => rollback.
 */
class BackfillPembayaran extends Command
{
    protected $signature = 'pembayaran:backfill
                            {--dry-run : Hanya laporan, tidak menulis (default)}
                            {--execute : Benar-benar menulis ke tabel pembayaran}
                            {--confirm-db= : Wajib di database selain yunas-coba: isi persis nama database aktif}';

    protected $description = 'Backfill tabel pembayaran dari transaksi lama (default dry-run)';

    /** Tabel yang tidak boleh berubah sama sekali oleh backfill. */
    private const GUARDED_TABLES = ['transaksi', 'transaksi_gateway', 'additional_transaksi', 'expenses', 'balance'];

    private array $anomalies = [];

    /**
     * Transaksi yang sudah punya pembayaran dari kasir/gateway (dibuat aplikasi setelah fitur aktif)
     * TIDAK di-backfill — kalau di-backfill, uangnya tercatat dua kali.
     */
    private const SQL_HAS_LIVE_PAYMENT = "EXISTS (SELECT 1 FROM pembayaran lp WHERE lp.transaksi_id = transaksi.transaction_id AND lp.source <> 'backfill')";

    public function handle(): int
    {
        $execute = $this->option('execute') && !$this->option('dry-run');
        $db = DB::getDatabaseName();

        $this->info(($execute ? '*** EXECUTE ***' : '*** DRY-RUN (tidak menulis apa pun) ***') . "  database: {$db}");
        // Pengaman: di luar yunas-coba (mis. production) nama database harus dikonfirmasi eksplisit.
        if ($db !== 'yunas-coba' && $this->option('confirm-db') !== $db) {
            $this->error("Database aktif: {$db}. Jalankan ulang dengan --confirm-db={$db} jika memang database ini yang dimaksud. Berhenti.");
            return self::FAILURE;
        }

        $before = $this->snapshot();
        [$plan, $skippedExisting] = $this->buildPlan();
        $this->printPlanSummary($plan, $skippedExisting);

        if (!$execute) {
            $ok = $this->validateDryRun($plan);
            $this->printAnomalies();
            $after = $this->snapshot();
            $ok = $this->compareSnapshots($before, $after) && $ok;
            $this->line('');
            $ok ? $this->info('DRY-RUN: semua validasi LULUS. Belum ada data yang ditulis.')
                : $this->error('DRY-RUN: ada validasi GAGAL. Jangan jalankan --execute sebelum diperiksa.');
            return $ok ? self::SUCCESS : self::FAILURE;
        }

        try {
            DB::transaction(function () use ($plan, $before) {
                $now = now()->format('Y-m-d H:i:s');
                foreach (array_chunk($plan, 200) as $chunk) {
                    DB::table('pembayaran')->insert(array_map(fn ($r) => $r + [
                        'source' => Pembayaran::SOURCE_BACKFILL,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $chunk));
                }

                $ok = $this->validateDatabase();
                $ok = $this->compareSnapshots($before, $this->snapshot()) && $ok;
                if (!$ok) {
                    throw new \RuntimeException('Validasi gagal setelah insert — seluruh backfill di-ROLLBACK.');
                }
            });
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            $this->printAnomalies();
            return self::FAILURE;
        }

        $this->printAnomalies();
        $this->info('EXECUTE: backfill selesai & di-commit. Semua validasi LULUS.');
        return self::SUCCESS;
    }

    // ─────────────────────────────────────────────────────────────────
    // Rencana baris
    // ─────────────────────────────────────────────────────────────────

    private function buildPlan(): array
    {
        // Income per receipt_code, urut paling awal (expense_date, lalu id).
        $incomes = [];
        foreach (DB::table('expenses')->where('type', 'income')->orderBy('expense_date')->orderBy('id')
                     ->get(['id', 'name', 'amount', 'expense_date']) as $row) {
            $incomes[$row->name][] = $row;
        }

        $existing = DB::table('pembayaran')->whereNotNull('backfill_key')->pluck('backfill_key')->flip();

        $plan = [];
        $skippedExisting = 0;

        $liveCount = DB::table('transaksi')->whereIn('status', ['sudah dibayar', 'dp'])
            ->whereRaw(self::SQL_HAS_LIVE_PAYMENT)->count();
        if ($liveCount > 0) {
            $this->line("Transaksi yang sudah punya pembayaran dari kasir/gateway & dilewati: {$liveCount}");
        }

        $transaksis = DB::table('transaksi')
            ->whereIn('status', ['sudah dibayar', 'dp'])
            ->whereRaw('NOT ' . self::SQL_HAS_LIVE_PAYMENT)
            ->orderBy('transaction_id')
            ->get(['transaction_id', 'receipt_code', 'status', 'total_price', 'dp_amount', 'payment_type', 'created_at', 'updated_at']);

        foreach ($transaksis as $t) {
            $id = $t->transaction_id;
            $total = (float) $t->total_price;
            $dp = (float) ($t->dp_amount ?? 0);
            $metode = Pembayaran::metodeFromPaymentType($t->payment_type);
            $rows = [];

            if ($metode === 'unknown') {
                $this->anomaly('payment_type none/kosong', $t, "status={$t->status}");
            }

            if ($t->status === 'sudah dibayar') {
                [$pelunasanAt, $pelunasanNote] = $this->resolveIncomeDate($t, $incomes[$t->receipt_code] ?? []);

                if ($dp > 0) {
                    if ($t->created_at === null) {
                        $this->anomaly('created_at NULL', $t, 'DP dilewati');
                    } else {
                        $rows[] = $this->row($id, 'dp', $dp, $metode, $t->created_at, 'tanggal DP diperkirakan dari created_at');
                    }
                    $sisa = round($total - $dp, 2);
                    if ($sisa > 0) {
                        $rows[] = $this->row($id, 'pelunasan', $sisa, $metode, $pelunasanAt, $pelunasanNote);
                    } else {
                        $this->anomaly('pelunasan <= 0 (dp_amount >= total_price)', $t, "total={$total} dp={$dp}");
                    }
                    if ($t->created_at !== null && $pelunasanAt !== null && $pelunasanAt < $t->created_at) {
                        $this->anomaly('paid_at pelunasan < paid_at DP (created_at)', $t, "dp={$t->created_at} pelunasan={$pelunasanAt}");
                    }
                } else {
                    if ($total > 0) {
                        $rows[] = $this->row($id, 'penuh', $total, $metode, $pelunasanAt, $pelunasanNote);
                    } else {
                        $this->anomaly('lunas dengan total_price 0 (tidak dibuat baris)', $t, "total={$total}");
                    }
                }
            } else { // dp
                if ($dp > 0) {
                    if ($t->created_at === null) {
                        $this->anomaly('created_at NULL', $t, 'DP dilewati');
                    } else {
                        $rows[] = $this->row($id, 'dp', $dp, $metode, $t->created_at, 'tanggal DP diperkirakan dari created_at');
                    }
                } else {
                    $this->anomaly('status dp tapi dp_amount 0/NULL (tidak dibuat baris)', $t, "total={$total}");
                }
            }

            foreach ($rows as $r) {
                if ($r['paid_at'] === null) {
                    $this->anomaly('paid_at tidak bisa ditentukan', $t, "jenis={$r['jenis']}");
                    continue;
                }
                $key = "{$id}-{$r['jenis']}";
                if (isset($existing[$key])) {
                    $skippedExisting++;
                    continue;
                }
                $plan[] = $r;
            }
        }

        return [$plan, $skippedExisting];
    }

    /**
     * Tanggal pelunasan dari expenses (expense_date bertipe DATE).
     * Jam: ambil dari transaksi.updated_at jika tanggalnya sama, selain itu 00:00:00.
     * Tanpa income: fallback ke updated_at.
     */
    private function resolveIncomeDate(object $t, array $incomeRows): array
    {
        if (count($incomeRows) > 1) {
            $this->anomaly('income ganda di expenses', $t, implode(', ', array_map(
                fn ($r) => "#{$r->id} {$r->expense_date} Rp" . number_format((float) $r->amount, 0, ',', '.'),
                $incomeRows
            )) . ' — dipakai yang paling awal');
        }

        if (empty($incomeRows)) {
            $this->anomaly('lunas tanpa income di expenses', $t, "fallback updated_at={$t->updated_at}");
            return [$t->updated_at, 'tanpa income di expenses; tanggal dari updated_at'];
        }

        $date = substr((string) $incomeRows[0]->expense_date, 0, 10);
        if ($t->updated_at !== null && substr($t->updated_at, 0, 10) === $date) {
            return [$t->updated_at, 'tanggal dari expenses; jam dari updated_at'];
        }

        return ["{$date} 00:00:00", 'tanggal dari expenses; jam tidak diketahui (00:00)'];
    }

    private function row(int $id, string $jenis, float $amount, string $metode, ?string $paidAt, string $note): array
    {
        return [
            'transaksi_id' => $id,
            'amount' => number_format($amount, 2, '.', ''),
            'jenis' => $jenis,
            'metode' => $metode,
            'paid_at' => $paidAt,
            'note' => mb_substr($note, 0, 191),
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    // Validasi
    // ─────────────────────────────────────────────────────────────────

    /** Target uang dari tabel transaksi. */
    private function expectedTotals(): array
    {
        $r = DB::selectOne("
            SELECT
              COALESCE(SUM(CASE WHEN status='sudah dibayar' THEN total_price END),0) AS lunas,
              COALESCE(SUM(CASE WHEN status='dp' THEN COALESCE(dp_amount,0) END),0) AS dp
            FROM transaksi");
        return ['lunas' => (float) $r->lunas, 'dp' => (float) $r->dp, 'total' => round((float) $r->lunas + (float) $r->dp, 2)];
    }

    private function validateDryRun(array $plan): bool
    {
        // Gabungkan baris yang sudah ada di DB (non-void) + rencana.
        $sums = [];
        foreach (DB::table('pembayaran')->whereNull('voided_at')->get(['transaksi_id', 'amount']) as $r) {
            $sums[$r->transaksi_id] = ($sums[$r->transaksi_id] ?? 0) + (float) $r->amount;
        }
        foreach ($plan as $r) {
            $sums[$r['transaksi_id']] = ($sums[$r['transaksi_id']] ?? 0) + (float) $r['amount'];
        }

        return $this->runChecks($sums, array_sum(array_map(fn ($r) => (float) $r['amount'], $plan)) + (float) DB::table('pembayaran')->whereNull('voided_at')->sum('amount'));
    }

    private function validateDatabase(): bool
    {
        $sums = DB::table('pembayaran')->whereNull('voided_at')
            ->groupBy('transaksi_id')->selectRaw('transaksi_id, SUM(amount) s')
            ->pluck('s', 'transaksi_id')->map(fn ($v) => (float) $v)->all();

        $this->line('');
        $this->info('Isi tabel pembayaran setelah insert (di dalam transaksi DB):');
        $this->table(['jenis', 'source', 'baris', 'total'], DB::table('pembayaran')
            ->groupBy('jenis', 'source')->selectRaw('jenis, source, COUNT(*) n, SUM(amount) s')->get()
            ->map(fn ($r) => [$r->jenis, $r->source, $r->n, $this->rp($r->s)])->all());

        return $this->runChecks($sums, (float) DB::table('pembayaran')->whereNull('voided_at')->sum('amount'));
    }

    private function runChecks(array $sumsByTransaksi, float $grandTotal): bool
    {
        $ok = true;
        $exp = $this->expectedTotals();

        $this->line('');
        $this->info('VALIDASI');
        $totalOk = abs($grandTotal - $exp['total']) < 0.005;
        $ok = $ok && $totalOk;
        $this->line(sprintf('  [%s] SUM(pembayaran) %s == SUM(total lunas) %s + SUM(dp_amount status dp) %s = %s',
            $totalOk ? 'OK' : 'GAGAL', $this->rp($grandTotal), $this->rp($exp['lunas']), $this->rp($exp['dp']), $this->rp($exp['total'])));

        $bad = [];
        foreach (DB::table('transaksi')->whereIn('status', ['sudah dibayar', 'dp'])
                     ->get(['transaction_id', 'receipt_code', 'status', 'total_price', 'dp_amount']) as $t) {
            $target = $t->status === 'sudah dibayar' ? (float) $t->total_price : (float) ($t->dp_amount ?? 0);
            $got = $sumsByTransaksi[$t->transaction_id] ?? 0.0;
            if (abs($got - $target) >= 0.005) {
                $bad[] = [$t->transaction_id, $t->receipt_code, $t->status, $this->rp($target), $this->rp($got)];
            }
        }
        $this->line(sprintf('  [%s] Per transaksi: lunas => SUM == total_price, dp => SUM == dp_amount (%d selisih)',
            empty($bad) ? 'OK' : 'GAGAL', count($bad)));
        if ($bad) {
            $ok = false;
            $this->table(['id', 'receipt', 'status', 'target', 'pembayaran'], array_slice($bad, 0, 30));
        }

        // Tidak boleh ada pembayaran untuk transaksi di luar lunas/dp.
        $orphan = DB::table('pembayaran')->join('transaksi', 'transaksi.transaction_id', '=', 'pembayaran.transaksi_id')
            ->whereNull('pembayaran.voided_at')->whereNotIn('transaksi.status', ['sudah dibayar', 'dp'])->count();
        $this->line(sprintf('  [%s] Pembayaran pada transaksi berstatus lain: %d', $orphan === 0 ? 'OK' : 'GAGAL', $orphan));
        $ok = $ok && $orphan === 0;

        return $ok;
    }

    // ─────────────────────────────────────────────────────────────────
    // Snapshot tabel yang dijaga
    // ─────────────────────────────────────────────────────────────────

    private function snapshot(): array
    {
        $snap = [];
        foreach (self::GUARDED_TABLES as $t) {
            $snap["{$t}.rows"] = DB::table($t)->count();
            $snap["{$t}.checksum"] = (string) DB::selectOne("CHECKSUM TABLE `{$t}`")->Checksum;
        }
        // CRC per kolom asli transaksi (tidak terpengaruh kolom baru gateway_id).
        $snap['transaksi.crc_kolom_lama'] = (string) DB::selectOne("
            SELECT SUM(CRC32(CONCAT_WS('|', transaction_id, order_id, status, payment_type, total_price,
                   dp_amount, discount, receipt_code, created_at, updated_at))) s FROM transaksi")->s;
        $snap['balance.amount'] = (string) DB::table('balance')->sum('amount');
        $snap['expenses.income'] = (string) DB::table('expenses')->where('type', 'income')->sum('amount');
        return $snap;
    }

    private function compareSnapshots(array $before, array $after): bool
    {
        $rows = [];
        $ok = true;
        foreach ($before as $k => $v) {
            $same = $v === ($after[$k] ?? null);
            $ok = $ok && $same;
            $rows[] = [$k, $v, $after[$k] ?? '-', $same ? 'OK' : 'BERUBAH!'];
        }
        $this->line('');
        $this->info('TABEL YANG DIJAGA (sebelum vs sesudah)');
        $this->table(['item', 'sebelum', 'sesudah', 'status'], $rows);
        return $ok;
    }

    // ─────────────────────────────────────────────────────────────────
    // Laporan
    // ─────────────────────────────────────────────────────────────────

    private function printPlanSummary(array $plan, int $skippedExisting): void
    {
        $by = [];
        foreach ($plan as $r) {
            $by[$r['jenis']]['n'] = ($by[$r['jenis']]['n'] ?? 0) + 1;
            $by[$r['jenis']]['s'] = ($by[$r['jenis']]['s'] ?? 0) + (float) $r['amount'];
        }
        $rows = [];
        foreach (['dp', 'pelunasan', 'penuh'] as $j) {
            $rows[] = [$j, $by[$j]['n'] ?? 0, $this->rp($by[$j]['s'] ?? 0)];
        }
        $rows[] = ['TOTAL', count($plan), $this->rp(array_sum(array_column($by, 's')))];

        $this->line('');
        $this->info('RENCANA BARIS BARU (source=backfill)');
        $this->table(['jenis', 'baris', 'total'], $rows);

        $metode = [];
        foreach ($plan as $r) {
            $metode[$r['metode']]['n'] = ($metode[$r['metode']]['n'] ?? 0) + 1;
            $metode[$r['metode']]['s'] = ($metode[$r['metode']]['s'] ?? 0) + (float) $r['amount'];
        }
        $this->table(['metode', 'baris', 'total'], array_map(fn ($k, $v) => [$k, $v['n'], $this->rp($v['s'])], array_keys($metode), $metode));

        $notes = [];
        foreach ($plan as $r) {
            $notes[$r['jenis'] . ' | ' . $r['note']] = ($notes[$r['jenis'] . ' | ' . $r['note']] ?? 0) + 1;
        }
        $this->table(['jenis | sumber tanggal', 'baris'], array_map(fn ($k, $v) => [$k, $v], array_keys($notes), $notes));

        $this->line("Baris backfill yang sudah ada & dilewati (idempoten): {$skippedExisting}");

        // Ekspektasi dihitung dari data (rumus bagian 3 prompt tahap 1).
        $e = DB::selectOne("
            SELECT
              SUM(status='sudah dibayar' AND dp_amount > 0 AND total_price - dp_amount > 0) AS lunas_dp,
              SUM(status='sudah dibayar' AND dp_amount > 0 AND total_price - dp_amount <= 0) AS lunas_dp_tanpa_sisa,
              SUM(status='sudah dibayar' AND (dp_amount IS NULL OR dp_amount <= 0) AND total_price > 0) AS lunas_penuh,
              SUM(status='sudah dibayar' AND (dp_amount IS NULL OR dp_amount <= 0) AND total_price <= 0) AS lunas_nol,
              SUM(status='dp' AND dp_amount > 0) AS dp_valid,
              SUM(status='dp' AND (dp_amount IS NULL OR dp_amount <= 0)) AS dp_nol
            FROM transaksi WHERE NOT " . self::SQL_HAS_LIVE_PAYMENT);
        $expectedRows = 2 * (int) $e->lunas_dp + (int) $e->lunas_dp_tanpa_sisa + (int) $e->lunas_penuh + (int) $e->dp_valid;
        $this->line(sprintf(
            'Ekspektasi dari data (tanpa transaksi yang sudah punya pembayaran kasir/gateway): lunas+DP %d x2 + lunas+DP tanpa sisa %d + lunas penuh %d + dp valid %d = %d baris, %s '
            . '(dilewati: lunas total 0 = %d, dp tanpa nominal = %d).',
            $e->lunas_dp, $e->lunas_dp_tanpa_sisa, $e->lunas_penuh, $e->dp_valid, $expectedRows,
            'total uang lihat VALIDASI', $e->lunas_nol, $e->dp_nol
        ));
        $this->line('Total baris backfill (baru + sudah ada): ' . (count($plan) + $skippedExisting)
            . (count($plan) + $skippedExisting === $expectedRows ? '  [OK sesuai ekspektasi]' : '  [BEDA dari ekspektasi — periksa anomali]'));
    }

    private function anomaly(string $type, object $t, string $detail): void
    {
        $this->anomalies[$type][] = [$t->transaction_id, $t->receipt_code, $detail];
    }

    private function printAnomalies(): void
    {
        $this->line('');
        $this->info('ANOMALI');
        if (empty($this->anomalies)) {
            $this->line('  (tidak ada)');
            return;
        }
        foreach ($this->anomalies as $type => $list) {
            $this->warn("  {$type}: " . count($list));
            $this->table(['id', 'receipt', 'detail'], array_slice($list, 0, 15));
            if (count($list) > 15) {
                $this->line('  ... ' . (count($list) - 15) . ' lainnya: ' . implode(', ', array_map(fn ($r) => $r[0], array_slice($list, 15))));
            }
        }
    }

    private function rp($v): string
    {
        return 'Rp' . number_format((float) $v, 0, ',', '.');
    }
}
