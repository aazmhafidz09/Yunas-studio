<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Gateway;
use App\Models\Promo;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Export /expenses financial records to Excel (.xlsx) by:
 *  - daily    (Per Hari)
 *  - monthly  (Tiap Bulan)
 *  - yearly   (Tiap Tahun)
 *  - customer (Per Customer: semua customer atau 1 customer tertentu)
 */
class ExpenseExportController extends Controller
{
    private const MONTH_NAMES_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function export(Request $request)
    {
        $this->authorize('viewAny', Expense::class);

        $validated = $request->validate([
            'mode' => 'required|in:daily,monthly,yearly,customer',
            'date' => 'nullable|date|required_if:mode,daily',
            'month' => 'nullable|integer|min:1|max:12|required_if:mode,monthly',
            'year' => 'nullable|integer|min:2000|max:2100|required_if:mode,monthly,yearly',
            'type' => 'nullable|in:income,expense,debt',
            'category_id' => 'nullable|integer',
            'customer_query' => 'nullable|string|max:150',
            'customer_period' => 'nullable|in:all,yearly,monthly,daily',
        ], [
            'mode.required' => 'Pilih jenis export Excel terlebih dahulu.',
            'date.required_if' => 'Pilih tanggal terlebih dahulu untuk export per hari.',
            'month.required_if' => 'Pilih bulan terlebih dahulu untuk export per bulan.',
            'year.required_if' => 'Pilih tahun terlebih dahulu.',
        ]);

        $mode = $validated['mode'];

        return match ($mode) {
            'daily' => $this->exportDaily($request, $validated),
            'monthly' => $this->exportMonthly($request, $validated),
            'yearly' => $this->exportYearly($request, $validated),
            'customer' => $this->exportByCustomer($request, $validated),
        };
    }

    /**
     * Mode 1: Export Per Hari
     */
    private function exportDaily(Request $request, array $validated)
    {
        $date = Carbon::parse($validated['date'])->startOfDay();
        $query = $this->baseExpenseQuery($validated)
            ->whereDate('expense_date', $date->toDateString())
            ->orderBy('expense_date')
            ->orderBy('id');

        $records = $query->get();

        $spreadsheet = new Spreadsheet();
        $detailSheet = $spreadsheet->getActiveSheet();
        $detailSheet->setTitle('Detail Harian');

        $periodLabel = 'Tanggal: ' . $date->format('d') . ' ' . (self::MONTH_NAMES_ID[$date->month] ?? $date->format('F')) . ' ' . $date->format('Y');
        $this->buildDetailSheet($detailSheet, 'Laporan Keuangan Harian — Yunas Studio', $periodLabel, $records);

        $catSheet = $spreadsheet->createSheet();
        $catSheet->setTitle('Per Kategori');
        $this->buildCategorySummarySheet($catSheet, 'Ringkasan Kategori Harian — Yunas Studio', $periodLabel, $records);

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'keuangan_harian_' . $date->format('Ymd') . '.xlsx';

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Mode 2: Export Tiap Bulan (Sheet 1: Rekap Per Hari, Sheet 2: Detail Transaksi, Sheet 3: Per Kategori)
     */
    private function exportMonthly(Request $request, array $validated)
    {
        $month = (int) $validated['month'];
        $year = (int) $validated['year'];
        $monthName = self::MONTH_NAMES_ID[$month] ?? Carbon::create($year, $month, 1)->format('F');
        $periodLabel = "Periode: {$monthName} {$year}";

        $records = $this->baseExpenseQuery($validated)
            ->whereYear('expense_date', $year)
            ->whereMonth('expense_date', $month)
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Rekap Per Hari dalam bulan tersebut
        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle('Rekap Per Hari');
        $this->buildMonthlyDailySummarySheet($summarySheet, "Rekap Keuangan Bulanan — {$monthName} {$year}", $periodLabel, $year, $month, $records);

        // Sheet 2: Detail transaksi
        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('Detail Bulanan');
        $this->buildDetailSheet($detailSheet, "Detail Keuangan Bulanan — {$monthName} {$year}", $periodLabel, $records);

        // Sheet 3: Rekap per kategori
        $catSheet = $spreadsheet->createSheet();
        $catSheet->setTitle('Per Kategori');
        $this->buildCategorySummarySheet($catSheet, "Ringkasan Kategori — {$monthName} {$year}", $periodLabel, $records);

        $spreadsheet->setActiveSheetIndex(0);
        $filename = sprintf('keuangan_bulanan_%04d_%02d.xlsx', $year, $month);

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Mode 3: Export Tiap Tahun (Sheet 1: Rekap Per Bulan Jan-Des, Sheet 2: Per Kategori, Sheet 3: Detail Tahunan)
     */
    private function exportYearly(Request $request, array $validated)
    {
        $year = (int) $validated['year'];
        $periodLabel = "Tahun: {$year}";

        $records = $this->baseExpenseQuery($validated)
            ->whereYear('expense_date', $year)
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Rekap Per Bulan (Jan - Des)
        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle('Rekap Per Bulan');
        $this->buildYearlyMonthlySummarySheet($summarySheet, "Rekap Keuangan Tahunan — {$year}", $periodLabel, $year, $records);

        // Sheet 2: Per Kategori
        $catSheet = $spreadsheet->createSheet();
        $catSheet->setTitle('Per Kategori');
        $this->buildCategorySummarySheet($catSheet, "Ringkasan Kategori Tahun {$year}", $periodLabel, $records);

        // Sheet 3: Detail Tahunan
        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('Detail Tahunan');
        $this->buildDetailSheet($detailSheet, "Detail Keuangan Tahun {$year}", $periodLabel, $records);

        $spreadsheet->setActiveSheetIndex(0);
        $filename = "keuangan_tahunan_{$year}.xlsx";

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Mode 4: Export Per Customer (Rekap per Customer + Detail Transaksi per Customer)
     */
    private function exportByCustomer(Request $request, array $validated)
    {
        $customerPeriod = $validated['customer_period'] ?? 'all';
        $customerQuery = trim((string) ($validated['customer_query'] ?? ''));

        $query = Expense::with('category')
            ->where('type', 'income')
            ->orderBy('expense_date')
            ->orderBy('id');

        $periodLabel = 'Periode: Semua Waktu';
        if ($customerPeriod === 'daily' && !empty($validated['date'])) {
            $d = Carbon::parse($validated['date']);
            $query->whereDate('expense_date', $d->toDateString());
            $periodLabel = 'Tanggal: ' . $d->format('d') . ' ' . (self::MONTH_NAMES_ID[$d->month] ?? $d->format('F')) . ' ' . $d->format('Y');
        } elseif ($customerPeriod === 'monthly' && !empty($validated['month']) && !empty($validated['year'])) {
            $m = (int) $validated['month'];
            $y = (int) $validated['year'];
            $query->whereYear('expense_date', $y)->whereMonth('expense_date', $m);
            $periodLabel = 'Periode: ' . (self::MONTH_NAMES_ID[$m] ?? $m) . " {$y}";
        } elseif ($customerPeriod === 'yearly' && !empty($validated['year'])) {
            $y = (int) $validated['year'];
            $query->whereYear('expense_date', $y);
            $periodLabel = "Periode: Tahun {$y}";
        }

        $incomeExpenses = $query->get();

        // Lookup matching Transaksi & Gateway by receipt_code to enrich customer name, phone, and packet info
        $receiptCodes = $incomeExpenses->pluck('name')->filter()->unique()->values()->all();
        $transaksiMap = [];
        $gatewayMap = [];

        if (!empty($receiptCodes) && Schema::hasTable('transaksi')) {
            $transaksiMap = Transaksi::with('packet.product')
                ->whereIn('receipt_code', $receiptCodes)
                ->get()
                ->keyBy('receipt_code')
                ->all();
        }
        if (!empty($receiptCodes) && Schema::hasTable('transaksi_gateway')) {
            $gatewayMap = Gateway::with('packet.product')
                ->whereIn('receipt_code', $receiptCodes)
                ->get()
                ->keyBy('receipt_code')
                ->all();
        }

        $rows = [];
        $needle = mb_strtolower($customerQuery);
        $needleDigits = preg_replace('/\D/', '', $customerQuery);

        foreach ($incomeExpenses as $exp) {
            $matched = $transaksiMap[$exp->name] ?? $gatewayMap[$exp->name] ?? null;
            $parsed = $this->parseCustomerFromDescription($exp->description);

            $custName = trim((string) ($matched?->customer_name ?: $parsed['name'] ?: ''));
            $custPhone = trim((string) ($matched?->phone_number ?: $parsed['phone'] ?: ''));

            // Skip generic non-customer income if customer name & phone are both absent unless no filter
            if ($custName === '' && $custPhone === '') {
                $custName = 'Pemasukan Umum / Non-Customer';
            }

            if ($customerQuery !== '') {
                $normPhone = Promo::normalizePhone($custPhone) ?? '';
                $hayName = mb_strtolower($custName);
                $hayPhone = mb_strtolower($custPhone);
                $hayDesc = mb_strtolower((string) $exp->description);
                $matchName = str_contains($hayName, $needle) || str_contains($hayDesc, $needle);
                $matchPhone = $needleDigits !== '' && (str_contains(preg_replace('/\D/', '', $hayPhone), $needleDigits) || str_contains($normPhone, $needleDigits));
                if (!$matchName && !$matchPhone) {
                    continue;
                }
            }

            $groupKey = Promo::normalizePhone($custPhone) ?: ('name:' . mb_strtolower($custName));
            $productPacket = $matched?->packet
                ? trim(($matched->packet->product?->name ?? '') . ' - ' . ($matched->packet->name ?? ''), ' -')
                : ($exp->category?->name ?? '-');

            $rows[] = [
                'group_key' => $groupKey,
                'customer_name' => $custName,
                'customer_phone' => $custPhone ?: '-',
                'expense_date' => $exp->expense_date ? Carbon::parse($exp->expense_date) : null,
                'receipt_code' => $exp->name,
                'category' => $exp->category?->name ?? '-',
                'product_packet' => $productPacket ?: '-',
                'amount' => (float) $exp->amount,
                'note' => trim((string) ($exp->keterangan ?: $exp->description ?: '')),
            ];
        }

        // Group into customer summaries
        $grouped = [];
        foreach ($rows as $r) {
            $k = $r['group_key'];
            if (!isset($grouped[$k])) {
                $grouped[$k] = [
                    'customer_name' => $r['customer_name'],
                    'customer_phone' => $r['customer_phone'],
                    'count' => 0,
                    'total' => 0.0,
                    'first_date' => $r['expense_date'],
                    'last_date' => $r['expense_date'],
                ];
            }
            $grouped[$k]['count']++;
            $grouped[$k]['total'] += $r['amount'];
            if ($r['expense_date']) {
                if (!$grouped[$k]['first_date'] || $r['expense_date']->lt($grouped[$k]['first_date'])) {
                    $grouped[$k]['first_date'] = $r['expense_date'];
                }
                if (!$grouped[$k]['last_date'] || $r['expense_date']->gt($grouped[$k]['last_date'])) {
                    $grouped[$k]['last_date'] = $r['expense_date'];
                }
            }
        }

        // Sort customer summary by total descending
        usort($grouped, fn ($a, $b) => $b['total'] <=> $a['total']);

        // Sort detail rows by customer name then date
        usort($rows, function ($a, $b) {
            $cmp = strcasecmp($a['customer_name'], $b['customer_name']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return ($a['expense_date']?->timestamp ?? 0) <=> ($b['expense_date']?->timestamp ?? 0);
        });

        $subtitle = $periodLabel . ($customerQuery !== '' ? " | Filter Customer: {$customerQuery}" : ' | Semua Customer');

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Rekap Per Customer
        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle('Rekap Per Customer');
        $headers1 = ['No', 'Nama Customer', 'No. HP / WA', 'Jumlah Transaksi', 'Total Pemasukan', 'Transaksi Pertama', 'Transaksi Terakhir'];
        $lastCol1 = Coordinate::stringFromColumnIndex(count($headers1));

        $this->writeSheetTitle($summarySheet, 'Rekap Pemasukan Per Customer — Yunas Studio', $subtitle, $lastCol1);
        $headerRow = 4;
        $this->writeHeaderRow($summarySheet, $headers1, $headerRow, $lastCol1);

        $row = $headerRow + 1;
        $grandCount = 0;
        $grandTotal = 0.0;

        foreach ($grouped as $idx => $cust) {
            $grandCount += $cust['count'];
            $grandTotal += $cust['total'];

            $summarySheet->fromArray([
                $idx + 1,
                $cust['customer_name'],
                $cust['customer_phone'],
                $cust['count'],
                $cust['total'],
                $cust['first_date'] ? $cust['first_date']->format('d/m/Y') : '-',
                $cust['last_date'] ? $cust['last_date']->format('d/m/Y') : '-',
            ], null, "A{$row}");
            $summarySheet->setCellValueExplicit("C{$row}", (string) $cust['customer_phone'], DataType::TYPE_STRING);
            $row++;
        }

        if (empty($grouped)) {
            $summarySheet->setCellValue("A{$row}", 'Tidak ada data pemasukan customer pada periode / filter ini.');
            $summarySheet->mergeCells("A{$row}:{$lastCol1}{$row}");
            $row++;
        }

        $summarySheet->setCellValue("A{$row}", 'TOTAL (' . count($grouped) . ' customer)');
        $summarySheet->mergeCells("A{$row}:C{$row}");
        $summarySheet->setCellValue("D{$row}", $grandCount);
        $summarySheet->setCellValue("E{$row}", $grandTotal);
        $this->styleTotalRow($summarySheet, $row, $lastCol1);
        $summarySheet->getStyle('E' . ($headerRow + 1) . ":E{$row}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
        $this->finalizeSheet($summarySheet, $headerRow, $row, count($headers1));

        // Sheet 2: Detail Per Customer
        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('Detail Per Customer');
        $headers2 = ['No', 'Nama Customer', 'No. HP / WA', 'Tanggal', 'No. Nota / Nama', 'Kategori', 'Produk & Paket', 'Nominal'];
        $lastCol2 = Coordinate::stringFromColumnIndex(count($headers2));

        $this->writeSheetTitle($detailSheet, 'Detail Pemasukan Per Customer — Yunas Studio', $subtitle, $lastCol2);
        $this->writeHeaderRow($detailSheet, $headers2, $headerRow, $lastCol2);

        $dRow = $headerRow + 1;
        $detailTotal = 0.0;
        foreach ($rows as $idx => $r) {
            $detailTotal += $r['amount'];
            $detailSheet->fromArray([
                $idx + 1,
                $r['customer_name'],
                $r['customer_phone'],
                $r['expense_date'] ? $r['expense_date']->format('d/m/Y') : '-',
                $r['receipt_code'],
                $r['category'],
                $r['product_packet'],
                $r['amount'],
            ], null, "A{$dRow}");
            $detailSheet->setCellValueExplicit("C{$dRow}", (string) $r['customer_phone'], DataType::TYPE_STRING);
            $dRow++;
        }

        if (empty($rows)) {
            $detailSheet->setCellValue("A{$dRow}", 'Tidak ada rincian pemasukan customer pada periode / filter ini.');
            $detailSheet->mergeCells("A{$dRow}:{$lastCol2}{$dRow}");
            $dRow++;
        }

        $detailSheet->setCellValue("A{$dRow}", 'TOTAL (' . count($rows) . ' transaksi)');
        $detailSheet->mergeCells("A{$dRow}:G{$dRow}");
        $detailSheet->setCellValue("H{$dRow}", $detailTotal);
        $this->styleTotalRow($detailSheet, $dRow, $lastCol2);
        $detailSheet->getStyle('H' . ($headerRow + 1) . ":H{$dRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
        $this->finalizeSheet($detailSheet, $headerRow, $dRow, count($headers2));

        $spreadsheet->setActiveSheetIndex(0);
        $slug = $customerQuery !== '' ? '_' . preg_replace('/[^a-z0-9]+/i', '_', strtolower($customerQuery)) : '';
        $filename = 'keuangan_per_customer' . $slug . '_' . now()->format('Ymd') . '.xlsx';

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    private function baseExpenseQuery(array $validated)
    {
        $query = Expense::with('category');
        if (!empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }
        if (!empty($validated['category_id'])) {
            $query->where('category_id', (int) $validated['category_id']);
        }

        return $query;
    }

    private function buildDetailSheet(Worksheet $sheet, string $title, string $subtitle, Collection $records): void
    {
        $headers = ['No', 'Tanggal', 'Nama / No. Nota', 'Kategori', 'Tipe', 'Pemasukan', 'Pengeluaran', 'Hutang', 'Status Hutang', 'Keterangan'];
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        $this->writeSheetTitle($sheet, $title, $subtitle, $lastCol);
        $headerRow = 4;
        $this->writeHeaderRow($sheet, $headers, $headerRow, $lastCol);

        $row = $headerRow + 1;
        $sumIncome = 0.0;
        $sumExpense = 0.0;
        $sumDebt = 0.0;

        foreach ($records as $i => $item) {
            $inc = $item->type === 'income' ? (float) $item->amount : 0.0;
            $exp = $item->type === 'expense' ? (float) $item->amount : 0.0;
            $debt = $item->type === 'debt' ? (float) $item->amount : 0.0;

            $sumIncome += $inc;
            $sumExpense += $exp;
            $sumDebt += $debt;

            $sheet->fromArray([
                $i + 1,
                $item->expense_date ? Carbon::parse($item->expense_date)->format('d/m/Y') : '-',
                $item->name,
                $item->category?->name ?? '-',
                $item->type_label,
                $inc,
                $exp,
                $debt,
                $item->payment_status_label,
                trim((string) ($item->keterangan ?: $item->description ?: '')),
            ], null, "A{$row}");
            $row++;
        }

        if ($records->isEmpty()) {
            $sheet->setCellValue("A{$row}", 'Tidak ada data keuangan pada periode ini.');
            $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
            $row++;
        }

        // Total row
        $sheet->setCellValue("A{$row}", 'TOTAL (' . $records->count() . ' data)');
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("F{$row}", $sumIncome);
        $sheet->setCellValue("G{$row}", $sumExpense);
        $sheet->setCellValue("H{$row}", $sumDebt);
        $this->styleTotalRow($sheet, $row, $lastCol);

        // Net balance row
        $netRow = $row + 1;
        $sheet->setCellValue("A{$netRow}", 'SELISIH BERSIH (Pemasukan - Pengeluaran)');
        $sheet->mergeCells("A{$netRow}:E{$netRow}");
        $sheet->setCellValue("F{$netRow}", $sumIncome - $sumExpense);
        $sheet->mergeCells("F{$netRow}:H{$netRow}");
        $this->styleTotalRow($sheet, $netRow, $lastCol, 'E7F8EE');

        $sheet->getStyle('F' . ($headerRow + 1) . ":H{$netRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
        $sheet->getStyle('J' . ($headerRow + 1) . ":J{$netRow}")->getAlignment()->setWrapText(true);
        $this->finalizeSheet($sheet, $headerRow, $netRow, count($headers));
        $sheet->getColumnDimension('J')->setAutoSize(false)->setWidth(42);
    }

    private function buildMonthlyDailySummarySheet(Worksheet $sheet, string $title, string $subtitle, int $year, int $month, Collection $records): void
    {
        $headers = ['Tanggal', 'Jumlah Data', 'Total Pemasukan', 'Total Pengeluaran', 'Total Hutang', 'Selisih Bersih'];
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        $this->writeSheetTitle($sheet, $title, $subtitle, $lastCol);
        $headerRow = 4;
        $this->writeHeaderRow($sheet, $headers, $headerRow, $lastCol);

        $byDate = $records->groupBy(fn ($item) => $item->expense_date ? Carbon::parse($item->expense_date)->toDateString() : '');
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

        $row = $headerRow + 1;
        $totCount = 0;
        $totInc = 0.0;
        $totExp = 0.0;
        $totDebt = 0.0;

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $day = Carbon::create($year, $month, $d);
            $key = $day->toDateString();
            $dayItems = $byDate->get($key, collect());

            $count = $dayItems->count();
            $inc = (float) $dayItems->where('type', 'income')->sum('amount');
            $exp = (float) $dayItems->where('type', 'expense')->sum('amount');
            $debt = (float) $dayItems->where('type', 'debt')->sum('amount');

            $totCount += $count;
            $totInc += $inc;
            $totExp += $exp;
            $totDebt += $debt;

            $sheet->fromArray([
                $day->format('d/m/Y'),
                $count,
                $inc,
                $exp,
                $debt,
                $inc - $exp,
            ], null, "A{$row}");
            $row++;
        }

        $sheet->setCellValue("A{$row}", 'TOTAL BULAN');
        $sheet->setCellValue("B{$row}", $totCount);
        $sheet->setCellValue("C{$row}", $totInc);
        $sheet->setCellValue("D{$row}", $totExp);
        $sheet->setCellValue("E{$row}", $totDebt);
        $sheet->setCellValue("F{$row}", $totInc - $totExp);
        $this->styleTotalRow($sheet, $row, $lastCol);

        $sheet->getStyle('C' . ($headerRow + 1) . ":F{$row}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
        $this->finalizeSheet($sheet, $headerRow, $row, count($headers));
    }

    private function buildYearlyMonthlySummarySheet(Worksheet $sheet, string $title, string $subtitle, int $year, Collection $records): void
    {
        $headers = ['Bulan', 'Jumlah Data', 'Total Pemasukan', 'Total Pengeluaran', 'Total Hutang', 'Selisih Bersih'];
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        $this->writeSheetTitle($sheet, $title, $subtitle, $lastCol);
        $headerRow = 4;
        $this->writeHeaderRow($sheet, $headers, $headerRow, $lastCol);

        $byMonth = $records->groupBy(fn ($item) => $item->expense_date ? (int) Carbon::parse($item->expense_date)->month : 0);

        $row = $headerRow + 1;
        $totCount = 0;
        $totInc = 0.0;
        $totExp = 0.0;
        $totDebt = 0.0;

        for ($m = 1; $m <= 12; $m++) {
            $mItems = $byMonth->get($m, collect());
            $count = $mItems->count();
            $inc = (float) $mItems->where('type', 'income')->sum('amount');
            $exp = (float) $mItems->where('type', 'expense')->sum('amount');
            $debt = (float) $mItems->where('type', 'debt')->sum('amount');

            $totCount += $count;
            $totInc += $inc;
            $totExp += $exp;
            $totDebt += $debt;

            $sheet->fromArray([
                (self::MONTH_NAMES_ID[$m] ?? $m) . " {$year}",
                $count,
                $inc,
                $exp,
                $debt,
                $inc - $exp,
            ], null, "A{$row}");
            $row++;
        }

        $sheet->setCellValue("A{$row}", "TOTAL TAHUN {$year}");
        $sheet->setCellValue("B{$row}", $totCount);
        $sheet->setCellValue("C{$row}", $totInc);
        $sheet->setCellValue("D{$row}", $totExp);
        $sheet->setCellValue("E{$row}", $totDebt);
        $sheet->setCellValue("F{$row}", $totInc - $totExp);
        $this->styleTotalRow($sheet, $row, $lastCol);

        $sheet->getStyle('C' . ($headerRow + 1) . ":F{$row}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
        $this->finalizeSheet($sheet, $headerRow, $row, count($headers));
    }

    private function buildCategorySummarySheet(Worksheet $sheet, string $title, string $subtitle, Collection $records): void
    {
        $headers = ['No', 'Kategori', 'Jumlah Data', 'Total Pemasukan', 'Total Pengeluaran', 'Total Hutang'];
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        $this->writeSheetTitle($sheet, $title, $subtitle, $lastCol);
        $headerRow = 4;
        $this->writeHeaderRow($sheet, $headers, $headerRow, $lastCol);

        $grouped = $records->groupBy(fn ($item) => $item->category?->name ?? 'Tanpa Kategori');
        $rows = [];
        foreach ($grouped as $catName => $items) {
            $rows[] = [
                'name' => $catName,
                'count' => $items->count(),
                'income' => (float) $items->where('type', 'income')->sum('amount'),
                'expense' => (float) $items->where('type', 'expense')->sum('amount'),
                'debt' => (float) $items->where('type', 'debt')->sum('amount'),
            ];
        }
        usort($rows, fn ($a, $b) => ($b['income'] + $b['expense'] + $b['debt']) <=> ($a['income'] + $a['expense'] + $a['debt']));

        $row = $headerRow + 1;
        $totCount = 0;
        $totInc = 0.0;
        $totExp = 0.0;
        $totDebt = 0.0;

        foreach ($rows as $i => $cat) {
            $totCount += $cat['count'];
            $totInc += $cat['income'];
            $totExp += $cat['expense'];
            $totDebt += $cat['debt'];

            $sheet->fromArray([
                $i + 1,
                $cat['name'],
                $cat['count'],
                $cat['income'],
                $cat['expense'],
                $cat['debt'],
            ], null, "A{$row}");
            $row++;
        }

        if (empty($rows)) {
            $sheet->setCellValue("A{$row}", 'Tidak ada data kategori pada periode ini.');
            $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
            $row++;
        }

        $sheet->setCellValue("A{$row}", 'TOTAL');
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("C{$row}", $totCount);
        $sheet->setCellValue("D{$row}", $totInc);
        $sheet->setCellValue("E{$row}", $totExp);
        $sheet->setCellValue("F{$row}", $totDebt);
        $this->styleTotalRow($sheet, $row, $lastCol);

        $sheet->getStyle('D' . ($headerRow + 1) . ":F{$row}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
        $this->finalizeSheet($sheet, $headerRow, $row, count($headers));
    }

    private function parseCustomerFromDescription(?string $description): array
    {
        $text = (string) $description;
        $name = null;
        $phone = null;

        if (preg_match('/^Name:\s*(.+)$/mi', $text, $m)) {
            $name = trim($m[1]);
        }
        if (preg_match('/^Phone:\s*(.+)$/mi', $text, $m)) {
            $phone = trim($m[1]);
        }

        return ['name' => $name, 'phone' => $phone];
    }

    private function writeSheetTitle(Worksheet $sheet, string $title, string $subtitle, string $lastCol): void
    {
        $sheet->setCellValue('A1', $title);
        $sheet->setCellValue('A2', $subtitle);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setItalic(true);
    }

    private function writeHeaderRow(Worksheet $sheet, array $headers, int $headerRow, string $lastCol): void
    {
        $sheet->fromArray($headers, null, "A{$headerRow}");
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '5B73E8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private function styleTotalRow(Worksheet $sheet, int $row, string $lastCol, string $bgRgb = 'EEF0F7'): void
    {
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgRgb]],
        ]);
    }

    private function finalizeSheet(Worksheet $sheet, int $headerRow, int $lastRow, int $colCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D0D4E0');
        $sheet->getStyle('A' . ($headerRow + 1) . ":{$lastCol}{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        foreach (range(1, $colCount) as $col) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setAutoSize(true);
        }
        $sheet->freezePane('A' . ($headerRow + 1));
    }

    private function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename)
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
