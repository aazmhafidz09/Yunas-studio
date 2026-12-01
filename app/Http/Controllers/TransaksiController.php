<?php

namespace App\Http\Controllers;

use App\Models\Additional;
use App\Models\Packet;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Role;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Balance;
use App\Models\Gateway;
use App\Models\Pembayaran;
use App\Services\EditingQueueService;
use App\Services\PembayaranService;
use App\Services\ReferralService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class TransaksiController extends Controller
{
    // Definisi Urutan Status (Sangat Penting untuk Logika Berurutan)
    private $processStatuses = [
        'Pelanggan Belum Foto',
        'Pelanggan Pilih Foto',
        'Proses Edit',
        'Proses Cetak',
        'Selesai'
    ];

    // --- HELPER UTAMA UNTUK SECURITY (Mencegah IDOR) ---
    private function authorizeAccess(Transaksi $transaksi)
    {
        $user = auth()->user();
        if ($user->isAdmin() || $user->isKasir()) {
            return true;
        }
        if ($transaksi->user_id !== $user->id) {
            abort(403, 'AKSES DITOLAK: Anda tidak memiliki izin untuk melihat transaksi ini.');
        }
    }

    private function authorizeAdmin()
    {
        $user = auth()->user();
        if (!$user->isAdmin() && !$user->isKasir()) {
            abort(403, 'AKSES DITOLAK: Halaman ini khusus Admin/Kasir.');
        }
    }

    // ----------------------------------------------------

    public function index(Request $request)
    {
        // Eager load relationships termasuk detail paket dan additional
        $query = Transaksi::with([
            'packet.product', 
            'packet.printOptions', 
            'packet.additionalDefaults.additional', 
            'user', 
            'additionals'
        ]);
        
        $user = auth()->user();
        
        // Filter user biasa
        if ($user->isUser()) {
            $query->where('phone_number', $user->username);
        }
        
        // Filter Search
        $search = $request->input('search');
        $query->when($search, function ($q) use ($search) {
            $q->where(function($sub) use ($search) {
                $sub->where('receipt_code', 'like', "%$search%")
                    ->orWhere('customer_name', 'like', "%$search%");
            });
        })
        ->when($request->filled('payment_status'), function ($q) use ($request) {
            $q->where('status', $request->payment_status);
        })
        ->when($request->filled('process_status'), function ($q) use ($request) {
            $q->where('process_status', $request->process_status);
        })
        ->when($request->filled('packet_id'), function ($q) use ($request) {
            $q->where('packet_id', $request->packet_id);
        });

        // 2. Clone queries for separate Logic (List vs Cards)
        $listQuery = clone $query;
        // NOTE: $cardQuery will be redefined for Kasir to ensure "Do Not Sync" logic
        $cardQuery = clone $query; 

        // === SERVER SIDE FILTER FOR 'SEMBUNYIKAN SELESAI' ===
        // This fixes the pagination bug by filtering DB results before fetching
        if ($request->input('hide_completed') == '1') {
            $listQuery->where('process_status', '!=', 'Selesai');
        }
        // ====================================================

        $filterLabel = ""; 

        // 3. Role-Based Date Logic
        if ($user->isAdmin()) {
            // --- ADMIN LOGIC (Syncs Card & List) ---
            
            // Check if user manually clicked filter button (flag sent from view)
            $isManualFilter = $request->has('date_filter_applied');

            // Default to Current Month ONLY IF no manual filter applied
            if (!$isManualFilter && !$request->filled('start_date') && !$request->filled('end_date')) {
                $startOfMonth = Carbon::now()->startOfMonth()->format('Y-m-d');
                $endOfMonth = Carbon::now()->endOfMonth()->format('Y-m-d');

                // Apply to Cards & List
                $cardQuery->whereDate('created_at', '>=', $startOfMonth)
                          ->whereDate('created_at', '<=', $endOfMonth);
                $listQuery->whereDate('created_at', '>=', $startOfMonth)
                          ->whereDate('created_at', '<=', $endOfMonth);

                // Inject defaults into Request so the View's DatePicker is filled
                $request->merge(['start_date' => $startOfMonth, 'end_date' => $endOfMonth]);
                $filterLabel = "Bulan Ini";
            } else {
                // If Admin manually filters
                if ($request->filled('start_date')) {
                    $listQuery->whereDate('created_at', '>=', $request->start_date);
                    $cardQuery->whereDate('created_at', '>=', $request->start_date);
                }
                if ($request->filled('end_date')) {
                    $listQuery->whereDate('created_at', '<=', $request->end_date);
                    $cardQuery->whereDate('created_at', '<=', $request->end_date);
                }

                // Determine Label dynamically
                if ($request->filled('start_date') && $request->filled('end_date')) {
                    $start = Carbon::parse($request->start_date);
                    $end = Carbon::parse($request->end_date);
                    
                    if ($start->isToday() && $end->isToday()) {
                        $filterLabel = "Hari Ini";
                    } elseif ($start->isSameDay($start->copy()->startOfMonth()) && $end->isSameDay($end->copy()->endOfMonth()) && $start->isSameMonth($end)) {
                        $filterLabel = "Bulan " . $start->format('F');
                    } elseif ($start->isSameDay($start->copy()->startOfYear()) && $end->isSameDay($end->copy()->endOfYear()) && $start->isSameYear($end)) {
                        $filterLabel = "Tahun " . $start->format('Y');
                    } else {
                        $filterLabel = "Terfilter";
                    }
                } elseif (!$request->filled('start_date') && !$request->filled('end_date')) {
                    $filterLabel = "Semua Waktu";
                } else {
                    $filterLabel = "Terfilter";
                }
            }
        } 
        elseif ($user->isKasir()) {
            // --- KASIR LOGIC (Cards Locked to Today, List Flexible) ---
            
            // 1. CARDS: Strictly Today's Stats & IGNORE all filters (Search/Packet/Status)
            // We create a fresh query instance for cards
            $cardQuery = Transaksi::query(); 
            $cardQuery->whereDate('created_at', Carbon::today());
            
            $filterLabel = "Hari Ini"; // Fixed label for cards

            // 2. LIST: Standard filtering behavior (Search/Status/Packet inherited from $listQuery clone)
            // Apply Manual Date filter if present
            if ($request->filled('start_date')) $listQuery->whereDate('created_at', '>=', $request->start_date);
            if ($request->filled('end_date'))   $listQuery->whereDate('created_at', '<=', $request->end_date);
        }
        else {
            // USER LOGIC
             if ($request->filled('start_date')) {
                $listQuery->whereDate('created_at', '>=', $request->start_date);
                $cardQuery->whereDate('created_at', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $listQuery->whereDate('created_at', '<=', $request->end_date);
                $cardQuery->whereDate('created_at', '<=', $request->end_date);
            }
        }

        // 4. Calculate Card Stats (Using the specialized $cardQuery)
        // Note: Card stats show financial overview, so usually we don't hide 'Selesai' from these cards
        // unless explicitly requested to match the list exactly. For now, kept independent.
        $unpaidFull = (clone $cardQuery)->where('status', 'belum dibayar')->sum('total_price');
        $dpRemaining = (clone $cardQuery)->where('status', 'dp')->sum(DB::raw('total_price - COALESCE(dp_amount, 0)'));
        
        $totalBelumDibayar = $unpaidFull + $dpRemaining;
        $countBelumDibayar = (clone $cardQuery)->where('status', 'belum dibayar')->count();
        
        $totalDpPaid = (clone $cardQuery)->where('status', 'dp')->sum('dp_amount');
        $countDp = (clone $cardQuery)->where('status', 'dp')->count();
        
        $totalSudahDibayar = (clone $cardQuery)->where('status', 'sudah dibayar')->sum('total_price');
        $countSudahDibayar = (clone $cardQuery)->where('status', 'sudah dibayar')->count();
        
        $totalProfit = $totalDpPaid + $totalSudahDibayar;
        $totalOverallProfit = Transaksi::sum('total_price');


// Pendapatan Hari Ini: uang yang benar-benar masuk hari ini (pembayaran.paid_at),
        // tidak terpengaruh filter/search/role dan tidak bergantung pada transaksi.created_at.
        $todayPayments = Pembayaran::aktif()
            ->whereBetween('paid_at', [Carbon::today(), Carbon::today()->endOfDay()]);

        $todayRevenue = (float) (clone $todayPayments)->sum('amount');
        $todayRevenueByJenis = (clone $todayPayments)->groupBy('jenis')
            ->selectRaw('jenis, SUM(amount) total, COUNT(*) n')->get()->keyBy('jenis');
        $todayRevenueByMetode = (clone $todayPayments)->groupBy('metode')
            ->selectRaw('metode, SUM(amount) total, COUNT(*) n')->orderByDesc('total')->get();

        // Rincian untuk modal kartu "Pendapatan Hari Ini".
        $todayPaymentsList = (clone $todayPayments)
            ->with('transaksi:transaction_id,customer_name,receipt_code')
            ->orderBy('paid_at')->get();
        // Diinput hari ini tapi tanggal bayarnya hari lain (tidak masuk total hari ini).
        // Baris backfill dikecualikan karena semuanya dibuat saat migrasi data.
        $todayLateInputs = Pembayaran::aktif()
            ->where('source', '!=', Pembayaran::SOURCE_BACKFILL)
            ->whereBetween('created_at', [Carbon::today(), Carbon::today()->endOfDay()])
            ->where('paid_at', '<', Carbon::today())
            ->with('transaksi:transaction_id,customer_name,receipt_code')
            ->orderByDesc('paid_at')->get();
        
        // 5. Get List Data
        // Pembayaran aktif (tidak void) untuk kolom DP & Tanggal Lunas — eager load, tanpa N+1.
        $listQuery->with(['pembayaran' => fn ($q) => $q->aktif()->orderBy('paid_at')]);

        $sortBy = $request->input('sort_by', 'created_at');
        $sortDirection = strtolower($request->input('sort_direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        if ($sortBy === 'tanggal_lunas') {
            // Subquery MAX(paid_at) per transaksi (bukan join) agar baris tidak dobel.
            $listQuery->select('transaksi.*')
                ->selectSub(
                    Pembayaran::selectRaw('MAX(paid_at)')
                        ->whereColumn('pembayaran.transaksi_id', 'transaksi.transaction_id')
                        ->whereNull('pembayaran.voided_at')
                        ->whereIn('pembayaran.jenis', ['pelunasan', 'penuh']),
                    'tanggal_lunas'
                )
                ->orderBy('tanggal_lunas', $sortDirection)
                ->orderBy('transaksi.created_at', 'desc');
        } elseif (in_array($sortBy, ['total_price', 'created_at'])) {
            $listQuery->orderBy($sortBy, $sortDirection);
        } else {
            $listQuery->orderBy('created_at', 'desc');
        }

        $perPageOptions = [5, 10, 20, 50, 100];
        $perPage = $request->input('per_page', 10);
        if (!in_array($perPage, $perPageOptions)) $perPage = 10;
        
        $transactions = $listQuery->paginate($perPage)->withQueryString();
        
        $processStatuses = $this->processStatuses;
        $paymentStatuses = ['belum dibayar', 'dp', 'sudah dibayar'];
        $editingQueueService = app(EditingQueueService::class);
        $editingQueueSchedule = $editingQueueService->buildSchedule();

        if ($user->isUser()) {
             $userPacketIds = (clone $query)->distinct()->pluck('packet_id');
             $packetsForFilter = Packet::with('product')->whereIn('id', $userPacketIds)->orderBy('name')->get()->groupBy('product.name');
             return view('user.transaction.transaksi', compact('transactions', 'packetsForFilter', 'paymentStatuses', 'processStatuses', 'perPageOptions', 'editingQueueSchedule'));
        }

        $packetsForFilter = Packet::with('product')->whereHas('product')->orderBy('name')->get()->groupBy('product.name');

        return view('admin.transaction.transaksi', compact(
            'transactions', 'perPageOptions', 
            'totalBelumDibayar', 'countBelumDibayar',
            'totalDpPaid', 'countDp', 
            'totalSudahDibayar', 'countSudahDibayar',
            'totalProfit', 'totalOverallProfit', 
            'packetsForFilter', 'paymentStatuses', 'processStatuses',
            'filterLabel',
            'todayRevenue', 'todayRevenueByJenis', 'todayRevenueByMetode',
            'todayPaymentsList', 'todayLateInputs',
            'editingQueueSchedule'
        ));
    }

    public function create()
    {
        $this->authorizeAdmin();
        $packets = Packet::with('product')->where('is_active', 1)->get()->groupBy('product.name');
        $all_additionals = Additional::where('price', '>', 0)->orderBy('name')->get();
        return view('admin.transaction.create', compact('packets', 'all_additionals'));
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $validatedData = $request->validate([
            'customer_name'  => ['required', 'string', 'max:50'],
            'phone_number'   => ['required', 'string', 'max:20'],
            'status'         => ['required', 'in:belum dibayar,dp,sudah dibayar'],
            'packet_id'      => ['required', 'exists:packets,id'],
            'additionals'    => ['nullable', 'array'],
            'additionals.*.quantity' => ['required', 'integer', 'min:1'],
            'additionals.*.price'    => ['required', 'numeric', 'min:0'],
            'discount'       => ['nullable', 'numeric', 'min:0'],
            'dp_amount'      => ['nullable', 'numeric', 'min:0', 'required_if:status,dp'],
            'payment_type'   => ['nullable', 'string', Rule::in(array_keys(Pembayaran::PAYMENT_TYPES))],
            'referral_code'  => ['nullable', 'string', 'max:40'],
            'referral_bonus_id' => ['nullable', 'integer', 'exists:referral_bonuses,id'],
            'referral_bonus_name' => ['nullable', 'string', 'max:255'],
            'note'           => ['nullable', 'string'],
            'url_images'     => ['nullable', 'string', 'url'],
            'url_photos_result' => ['nullable', 'string', 'url'],
            'select_edit_photo' => ['nullable', 'string'],
            'select_print_photo'=> ['nullable', 'string'],
            'paid_at'        => ['nullable', 'date'],
        ]);

        DB::beginTransaction();
        try {
            $user = User::firstOrCreate(
                ['username' => $validatedData['phone_number']],
                [
                    'name' => $validatedData['customer_name'],
                    'password' => Hash::make($validatedData['phone_number']),
                    'role_id' => Role::where('name', 'User')->first()->id ?? 3,
                ]
            );

            $packet = Packet::findOrFail($validatedData['packet_id']);
            $subtotal = $packet->price;
            $discount = $validatedData['discount'] ?? 0;

            if (!empty($validatedData['additionals'])) {
                foreach ($validatedData['additionals'] as $details) {
                    $subtotal += $details['quantity'] * $details['price'];
                }
            }

            $totalPrice = $subtotal - $discount;
            $initialProcessStatus = !empty($validatedData['url_images']) ? 'Pelanggan Pilih Foto' : 'Pelanggan Belum Foto';
            
            // Set default payment type if not provided or status is 'belum dibayar'
            $paymentType = $validatedData['status'] == 'belum dibayar' ? 'none' : ($validatedData['payment_type'] ?? 'none');

            $transaksi = Transaksi::create([
                'user_id'         => $user->id,
                'customer_name'   => $validatedData['customer_name'],
                'phone_number'    => $validatedData['phone_number'],
                'status'          => $validatedData['status'],
                'process_status'  => $initialProcessStatus,
                'packet_id'       => $validatedData['packet_id'],
                'receipt_code'    => 'TEMP-' . uniqid(),
                'total_price'     => max(0, $totalPrice),
                'dp_amount'       => $validatedData['status'] === 'dp' ? $validatedData['dp_amount'] : null,
                'payment_type'    => $paymentType, 
                'discount'        => $discount,
                'note'            => $validatedData['note'] ?? null,
                'url_images'      => $validatedData['url_images'] ?? null,
                'url_photos_result' => $validatedData['url_photos_result'] ?? null,
                'select_edit_photo'  => $validatedData['select_edit_photo'] ?? null,
                'select_print_photo' => $validatedData['select_print_photo'] ?? null,
            ]);

            if (!empty($validatedData['additionals'])) {
                $syncData = [];
                foreach ($validatedData['additionals'] as $id => $details) {
                    $syncData[$id] = ['quantity' => $details['quantity'], 'price' => $details['price']];
                }
                $transaksi->additionals()->sync($syncData);
            }

            $transaksi->receipt_code = "INV/" . Carbon::now()->format('Ymd') . "/" . $transaksi->transaction_id;

            // Redeem kode referral (offline, 1 kali pakai) jika diisi
            $referralService = app(ReferralService::class);
            $rawReferralCode = trim((string) ($validatedData['referral_code'] ?? ''));
            if ($rawReferralCode !== '') {
                $redeem = $referralService->redeemCode($rawReferralCode, [
                    'channel' => 'offline',
                    'used_by_name' => $validatedData['customer_name'],
                    'used_by_phone' => $validatedData['phone_number'],
                    'used_transaction_id' => $transaksi->transaction_id,
                    'referral_bonus_id' => $validatedData['referral_bonus_id'] ?? null,
                    'referral_bonus_name' => $validatedData['referral_bonus_name'] ?? null,
                ]);

                if (!$redeem['valid'] || !$redeem['referral']) {
                    DB::rollBack();
                    return redirect()->back()->withInput()->with('error', $redeem['message']);
                }

                $transaksi->referral_code_id = $redeem['referral']->id;
                $transaksi->referral_code_used = $redeem['referral']->code;
                $transaksi->referral_bonus_name = $redeem['bonus_name'];
                $notePrefix = trim((string) $transaksi->note);
                $refLine = "Kode Referral: {$redeem['referral']->code} (Bonus: {$redeem['bonus_name']})";
                $transaksi->note = $notePrefix !== '' ? ($notePrefix . "\n" . $refLine) : $refLine;
            }

            $transaksi->save();

            // Otomatis buatkan kode referral untuk customer ini (untuk sesi foto selanjutnya)
            $customerReferral = $referralService->ensureCodeForCustomer([
                'owner_user_id' => $user->id,
                'owner_name' => $validatedData['customer_name'],
                'owner_phone' => $validatedData['phone_number'],
                'source_transaction_id' => $transaksi->transaction_id,
                'created_by' => auth()->id(),
            ]);

            // LOGIKA PEMASUKAN: Jika Lunas -> Catat; Jika Tidak -> Hapus (jika ada)
            if ($validatedData['status'] === 'sudah dibayar') {
                $this->recordIncome($transaksi);
            } else {
                $this->deleteIncome($transaksi);
            }

            app(PembayaranService::class)->sync($transaksi, null, $this->paidAtInput($request));

            DB::commit();
            $successMsg = 'Transaction created successfully.';
            if ($customerReferral) {
                $successMsg .= " Kode referral customer: {$customerReferral->code}";
            }
            return redirect()->route('transaksi.index')->with('success', $successMsg);
        } catch (\DomainException $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Failed to create transaction: ' . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════════
    // LUNASI BOOKING ONLINE — cari booking di transaksi_gateway (AJAX)
    // Hanya booking DP / lunas yang BELUM tertaut ke transaksi kasir.
    // ═══════════════════════════════════════════════════════════════════
    public function searchGateway(Request $request)
    {
        $this->authorizeAdmin();
        $q = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', '');

        // Semua booking di Payment Gateway (sama seperti halaman Payment Gateway), terbaru dulu.
        // Booking yang sudah ditautkan tetap tampil tapi tidak bisa dilunasi lagi.
        $linked = Transaksi::whereNotNull('gateway_id')->pluck('receipt_code', 'gateway_id');

        $page = Gateway::with('packet.product')
            ->when($status === 'tertaut', fn ($query) => $query->whereIn('transaction_id', $linked->keys()))
            ->when($status === 'belum_tertaut', fn ($query) => $query->whereNotIn('transaction_id', $linked->keys()))
            ->when(!in_array($status, ['', 'tertaut', 'belum_tertaut'], true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('customer_name', 'like', "%{$q}%")
                      ->orWhere('phone_number', 'like', "%{$q}%")
                      ->orWhere('order_id', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('transaction_id')
            ->paginate(10);

        return response()->json([
            'data' => $page->getCollection()->map(function (Gateway $g) use ($linked) {
                $total = (float) $g->total_price;
                $paid = $g->online_paid_amount;
                $linkedReceipt = $linked[$g->transaction_id] ?? null;
                return [
                    'id'              => $g->transaction_id,
                    'order_id'        => $g->order_id,
                    'customer_name'   => $g->customer_name,
                    'phone_number'    => $g->phone_number,
                    'status'          => $g->status,
                    'product'         => $g->packet->product->name ?? '-',
                    'packet_name'     => $g->packet->name ?? '-',
                    'packet'          => trim(($g->packet->product->name ?? '') . ' — ' . ($g->packet->name ?? '-'), ' —'),
                    'total_price'     => $total,
                    'paid_amount'     => $paid,
                    'has_online_paid' => $paid > 0,
                    'paid_at'         => $paid > 0 ? optional($g->online_paid_at)->format('d M Y H:i') : null,
                    'paid_at_value'   => $paid > 0 ? optional($g->online_paid_at)->format('Y-m-d\TH:i') : null,
                    'paid_at_source'  => $g->paid_at ? 'Xendit' : 'perkiraan (updated_at)',
                    'remaining'       => max(0, round($total - $paid, 2)),
                    'note'            => $g->customer_note,
                    'created_at'      => optional($g->created_at)->format('d M Y, H:i'),
                    'session_date'    => $g->session_date ? Carbon::parse($g->session_date)->translatedFormat('d M Y') : null,
                    'session_time'    => $g->session_time ? substr($g->session_time, 0, 5) : null,
                    'linked_receipt'  => $linkedReceipt,
                    'payable'         => !$linkedReceipt && !in_array($g->status, Gateway::STATUS_NOT_PAYABLE, true),
                ];
            })->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page'    => $page->lastPage(),
                'total'        => $page->total(),
                'from'         => $page->firstItem(),
                'to'           => $page->lastItem(),
            ],
        ]);
    }

    // ═══════════════════════════════════════════════════════════════════
    // LUNASI BOOKING ONLINE — buat transaksi kasir dari booking gateway
    // + catat pembayaran DP (xendit) & pelunasan (kasir).
    // Baris transaksi_gateway TIDAK diubah sama sekali.
    // ═══════════════════════════════════════════════════════════════════
    public function linkGateway(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'gateway_id'   => ['required', 'integer'],
            'pelunasan'    => ['nullable', 'numeric', 'min:0'],
            'payment_type' => ['nullable', 'string', Rule::in(array_keys(Pembayaran::PAYMENT_TYPES))],
            'dp_paid_at'   => ['nullable', 'date'],
            'paid_at'      => ['nullable', 'date'],
        ]);
        $dpPaidAt = $this->paidAtInput($request, 'dp_paid_at');
        $pelunasanPaidAt = $this->paidAtInput($request, 'paid_at');

        try {
            $transaksi = DB::transaction(function () use ($validated, $dpPaidAt, $pelunasanPaidAt) {
                $gateway = Gateway::whereKey($validated['gateway_id'])->lockForUpdate()->first();
                if (!$gateway) {
                    throw new \DomainException('Booking online tidak ditemukan.');
                }
                if (in_array($gateway->status, Gateway::STATUS_NOT_PAYABLE, true)) {
                    throw new \DomainException('Booking ini berstatus perlu review. Selesaikan dulu di menu Payment Gateway.');
                }
                if (Transaksi::where('gateway_id', $gateway->transaction_id)->lockForUpdate()->exists()) {
                    throw new \DomainException('Booking ini sudah ditautkan ke transaksi lain.');
                }
                if (empty($gateway->phone_number) || !Packet::whereKey($gateway->packet_id)->exists()) {
                    throw new \DomainException('Data booking tidak lengkap (nomor WA / paket). Lengkapi dulu di menu Transaksi Online.');
                }
                $isDp = $gateway->status === 'dp' && (float) $gateway->dp_amount > 0;
                $needsKasirPayment = $gateway->status !== 'sudah dibayar';
                if ($needsKasirPayment && empty($validated['payment_type'])) {
                    throw new \DomainException('Pilih metode pembayaran.');
                }

                $user = User::firstOrCreate(
                    ['username' => $gateway->phone_number],
                    [
                        'name' => $gateway->customer_name,
                        'password' => Hash::make($gateway->phone_number),
                        'role_id' => Role::where('name', 'User')->first()->id ?? 3,
                    ]
                );

                $orderIdFree = $gateway->order_id && !Transaksi::where('order_id', $gateway->order_id)->exists();

                $transaksi = Transaksi::create([
                    'user_id'        => $user->id,
                    'customer_name'  => mb_substr($gateway->customer_name, 0, 50),
                    'phone_number'   => $gateway->phone_number,
                    'status'         => 'sudah dibayar',
                    'process_status' => 'Pelanggan Belum Foto',
                    'packet_id'      => $gateway->packet_id,
                    'receipt_code'   => 'TEMP-' . uniqid(),
                    'total_price'    => max(0, (float) $gateway->total_price),
                    // Sama seperti update(): DP tetap disimpan saat status menjadi lunas.
                    'dp_amount'      => $isDp ? $gateway->dp_amount : null,
                    'payment_type'   => $needsKasirPayment ? $validated['payment_type'] : ($gateway->payment_type ?: 'none'),
                    'discount'       => (float) $gateway->discount,
                    'note'           => trim(($gateway->note ?? '') . "\n[Dari booking online {$gateway->order_id}]"),
                    'order_id'       => $orderIdFree ? $gateway->order_id : null,
                    'gateway_id'     => $gateway->transaction_id,
                    'session_date'   => $gateway->session_date,
                    'session_time'   => $gateway->session_time ? substr($gateway->session_time, 0, 5) : null,
                ]);

                $transaksi->receipt_code = "INV/" . Carbon::now()->format('Ymd') . "/" . $transaksi->transaction_id;
                $transaksi->save();

                // Pembukuan expenses + balance. Kalau webhook Xendit sudah mencatat income
                // untuk booking ini (lunas penuh online), baris itu DIPINDAHKAN ke transaksi
                // baru agar tidak dobel; kalau belum ada, catat seperti transaksi lunas biasa.
                if (!$this->moveGatewayIncome($transaksi, $gateway)) {
                    $this->recordIncome($transaksi);
                }

                app(PembayaranService::class)->recordFromGateway(
                    $transaksi,
                    $gateway,
                    isset($validated['pelunasan']) ? (float) $validated['pelunasan'] : null,
                    $validated['payment_type'] ?? null,
                    $dpPaidAt,
                    $pelunasanPaidAt
                );

                return $transaksi;
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('linkGateway gagal: ' . $e->getMessage());
            $msg = str_contains($e->getMessage(), 'transaksi_gateway_id_unique')
                ? 'Booking ini sudah ditautkan ke transaksi lain.'
                : 'Gagal menyimpan transaksi. Silakan coba lagi.';
            return response()->json(['message' => $msg], 422);
        }

        return response()->json([
            'message' => "Booking online berhasil dilunasi. Transaksi {$transaksi->receipt_code} dibuat.",
            'receipt_code' => $transaksi->receipt_code,
        ]);
    }

    public function edit(string $id)
    {
        $this->authorizeAdmin();
        $transaksi = Transaksi::with(['packet', 'additionals'])->findOrFail($id);
        $packets = Packet::with('product')->where('is_active', 1)->get()->groupBy('product.name');
        $all_additionals = Additional::where('price', '>', 0)->orderBy('name')->get();
        $canPrint = $transaksi->hasPrintableItems();
        return view('admin.transaction.edit', compact('transaksi', 'packets', 'all_additionals', 'canPrint'));
    }

    public function update(Request $request, string $id)
    {
        $this->authorizeAdmin();
        $transaksi = Transaksi::with('user')->findOrFail($id);

        $validatedData = $request->validate([
            'customer_name'  => ['required', 'string', 'max:50'],
            'phone_number'   => ['required', 'string', 'max:20'],
            'status'         => ['required', 'in:belum dibayar,dp,sudah dibayar'],
            'process_status' => ['required', Rule::in($this->processStatuses)], 
            'packet_id'      => ['required', 'exists:packets,id'],
            'additionals'    => ['nullable', 'array'],
            'additionals.*.quantity' => ['required', 'integer', 'min:1'],
            'additionals.*.price'    => ['required', 'numeric', 'min:0'],
            'discount'       => ['nullable', 'numeric', 'min:0'],
            'dp_amount'      => ['nullable', 'numeric', 'min:0', 'required_if:status,dp'],
            'payment_type'   => ['nullable', 'string', Rule::in(array_keys(Pembayaran::PAYMENT_TYPES))],
            'referral_code'  => ['nullable', 'string', 'max:40'],
            'referral_bonus_id' => ['nullable', 'integer', 'exists:referral_bonuses,id'],
            'referral_bonus_name' => ['nullable', 'string', 'max:255'],
            'note'           => ['nullable', 'string'],
            'url_images'     => ['nullable', 'string', 'url'],
            'url_photos_result' => ['nullable', 'string', 'url'],
            'select_edit_photo' => ['nullable', 'string'],
            'select_print_photo'=> ['nullable', 'string'],
            'paid_at'        => ['nullable', 'date'],
        ]);

        DB::beginTransaction();
        try {
            $user = User::firstOrCreate(
                ['username' => $validatedData['phone_number']],
                [
                    'name' => $validatedData['customer_name'],
                    'password' => Hash::make($validatedData['phone_number']),
                    'role_id' => Role::where('name', 'User')->first()->id ?? 3,
                ]
            );

            if ($user->name !== $validatedData['customer_name']) {
                $user->update(['name' => $validatedData['customer_name']]);
            }

            $packet = Packet::findOrFail($validatedData['packet_id']);
            $subtotal = $packet->price;
            $discount = $validatedData['discount'] ?? 0;

            if (!empty($validatedData['additionals'])) {
                foreach ($validatedData['additionals'] as $details) {
                    $subtotal += $details['quantity'] * $details['price'];
                }
            }

            $totalPrice = $subtotal - $discount;
            
            $processStatus = $validatedData['process_status'];
            if (!empty($validatedData['url_images']) && $processStatus === 'Pelanggan Belum Foto') {
                $processStatus = 'Pelanggan Pilih Foto';
            }

            // Link hasil foto baru diisi/diganti dan transaksi lunas -> otomatis "Selesai".
            $oldResultUrl = trim((string) $transaksi->url_photos_result);
            $newResultUrl = trim((string) ($validatedData['url_photos_result'] ?? ''));
            if ($newResultUrl !== '' && $newResultUrl !== $oldResultUrl && $validatedData['status'] === 'sudah dibayar') {
                $processStatus = 'Selesai';
            }

            // Logic to preserve DP amount when switching to 'sudah dibayar'
            $newDpAmount = null;
            if ($validatedData['status'] === 'dp') {
                $newDpAmount = $validatedData['dp_amount'];
            } elseif ($validatedData['status'] === 'sudah dibayar') {
                $newDpAmount = $transaksi->dp_amount;
            } else {
                $newDpAmount = null;
            }
            
            // Determine payment type
            $newPaymentType = 'none';
            if ($validatedData['status'] !== 'belum dibayar') {
                // If user provided a payment type, use it. Otherwise keep existing (unless it was none)
                if (isset($validatedData['payment_type'])) {
                    $newPaymentType = $validatedData['payment_type'];
                } else {
                     // Fallback: keep existing if valid, otherwise none
                     $newPaymentType = ($transaksi->payment_type != 'none') ? $transaksi->payment_type : 'none';
                }
            }

            $transaksi->update([
                'user_id'         => $user->id,
                'customer_name'   => $validatedData['customer_name'],
                'phone_number'    => $validatedData['phone_number'],
                'status'          => $validatedData['status'],
                'process_status'  => $processStatus,
                'packet_id'       => $validatedData['packet_id'],
                'total_price'     => max(0, $totalPrice),
                'dp_amount'       => $newDpAmount,
                'payment_type'    => $newPaymentType,
                'discount'        => $discount,
                'note'            => $validatedData['note'] ?? null,
                'url_images'      => $validatedData['url_images'] ?? null,
                'url_photos_result' => $validatedData['url_photos_result'] ?? null,
            ]);

            // Hanya ubah daftar pilihan foto jika field-nya memang dikirim dari form.
            // Form edit transaksi tidak memiliki field ini, sehingga sebelumnya pilihan foto
            // pelanggan (diisi dari menu Foto) ikut terhapus setiap kali transaksi disimpan.
            foreach (['select_edit_photo', 'select_print_photo'] as $field) {
                if ($request->has($field)) {
                    $transaksi->{$field} = $validatedData[$field] ?? null;
                }
            }
            if ($transaksi->isDirty(['select_edit_photo', 'select_print_photo'])) {
                $transaksi->save();
            }

            $this->syncEditingQueueTimestamps($transaksi);
            if ($transaksi->isDirty(['editing_queued_at', 'editing_completed_at'])) {
                $transaksi->save();
            }

            // LOGIKA PEMASUKAN DI UPDATE
            if ($validatedData['status'] === 'sudah dibayar') {
                $this->recordIncome($transaksi);
            } else {
                $this->deleteIncome($transaksi);
            }

            $syncData = [];
            if (!empty($validatedData['additionals'])) {
                foreach ($validatedData['additionals'] as $additional_id => $details) {
                    $syncData[$additional_id] = ['quantity' => $details['quantity'], 'price' => $details['price']];
                }
            }
            $transaksi->additionals()->sync($syncData);

            app(PembayaranService::class)->sync($transaksi, null, $this->paidAtInput($request));

            DB::commit();
            return redirect()->route('transaksi.index')->with('success', 'Transaction updated successfully.');
        } catch (\DomainException $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Failed to update transaction: ' . $e->getMessage());
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $this->authorizeAdmin();

        $transaksi = Transaksi::findOrFail($id);
        $field = $request->input('field');
        $value = $request->input('value');

        // Handle update khusus field URL
        if (in_array($field, ['url_images', 'url_photos_result'])) {
            $transaksi->{$field} = $value;
            if ($field === 'url_images' && !empty($value) && $transaksi->process_status === 'Pelanggan Belum Foto') {
                $transaksi->process_status = 'Pelanggan Pilih Foto';
            }
            $message = 'Link berhasil diperbarui.';
            if ($field === 'url_photos_result' && $transaksi->isDirty('url_photos_result')) {
                $message .= $this->autoSelesaiOnResultLink($transaksi);
            }
            $this->syncEditingQueueTimestamps($transaksi);
            $transaksi->save();
            return redirect()->back()->with('success', $message);
        }

        $paymentTypeRule = Rule::in(array_merge(['none'], array_keys(Pembayaran::PAYMENT_TYPES)));
        $request->validate([
            'paid_at' => ['nullable', 'date'],
            'payment_type' => ['nullable', $paymentTypeRule],
        ]);
        if ($field === 'payment_type') {
            $request->validate(['value' => ['required', $paymentTypeRule]]);
        }

        // Handle update status biasa
        DB::beginTransaction();
        try {
        $transaksi->{$field} = $value;
        
        if ($field === 'status') {
             // 1. Handle DP Amount
             if ($value === 'dp') {
                 $transaksi->dp_amount = $request->input('dp_amount');
             } elseif ($value === 'belum dibayar') {
                 $transaksi->dp_amount = null;
                 // Reset payment type to none if unpaid
                 $transaksi->payment_type = 'none'; 
             }
             
             // 2. Handle Payment Type
             if ($request->filled('payment_type')) {
                 $transaksi->payment_type = $request->input('payment_type');
             }

             // 3. Logic Income Record
             if ($value === 'sudah dibayar') {
                 $this->recordIncome($transaksi);
             } else {
                 $this->deleteIncome($transaksi);
             }
        } elseif ($field === 'payment_type') {
            // Handle direct change of payment type column without status change
            $transaksi->payment_type = $value;
        } elseif ($field === 'process_status') {
            $this->syncEditingQueueTimestamps($transaksi);
        }
        
        $transaksi->save();

        if ($field === 'status') {
            app(PembayaranService::class)->sync($transaksi, null, $this->paidAtInput($request));
        }

            DB::commit();
        } catch (\DomainException $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        
        if ($request->has('redirect_to') && $request->redirect_to == 'index') {
            return redirect()->route('transaksi.index')->with('success', 'Transaction status updated to ' . $value);
        }

        return back()->with('success', 'Status updated.');
    }

    public function updateSelections(Request $request, Transaksi $transaksi)
    {
        $this->authorizeAdmin();

        $request->validate([
            'selection_text' => 'nullable|string',
        ]);

        $text = $request->input('selection_text');
        $editPhotos = null;
        $printPhotos = null;

        if ($text) {
            $editHeaderPos = stripos($text, 'DAFTAR FOTO EDIT');
            $printHeaderPos = stripos($text, 'DAFTAR FOTO CETAK');

            if ($editHeaderPos !== false) {
                $start = $editHeaderPos + strlen('DAFTAR FOTO EDIT');
                if (preg_match('/\(.*?\)/', substr($text, $start), $matches, PREG_OFFSET_CAPTURE)) {
                     $start += $matches[0][1] + strlen($matches[0][0]);
                }
                $length = ($printHeaderPos !== false) ? $printHeaderPos - $start : strlen($text);
                $editPhotos = trim(substr($text, $start, $length));
            }

            if ($printHeaderPos !== false) {
                $start = $printHeaderPos + strlen('DAFTAR FOTO CETAK');
                $endPos = stripos($text, 'Terima kasih', $start);
                $length = ($endPos !== false) ? $endPos - $start : strlen($text);
                $printPhotos = trim(substr($text, $start, $length));
            }

            if (!$editPhotos && !$printPhotos && !$editHeaderPos && !$printHeaderPos) {
                $editPhotos = $text; 
            }
        }

        $transaksi->select_edit_photo = $editPhotos;
        $transaksi->select_print_photo = $printPhotos;
        
        if ($transaksi->process_status === 'Pelanggan Pilih Foto' && (!empty($editPhotos) || !empty($printPhotos))) {
            $transaksi->process_status = 'Proses Edit';
        }

        $this->syncEditingQueueTimestamps($transaksi);
        $transaksi->save();

        return redirect()->back()->with('success', 'Data pilihan foto pelanggan berhasil diperbarui.');
    }

    /**
     * Keep editing_queued_at and editing_completed_at aligned with process_status & result URL.
     */
    /**
     * Link hasil foto baru diisi/diganti -> status pengerjaan otomatis "Selesai".
     * Aturan lama tetap: "Selesai" hanya untuk transaksi yang sudah lunas.
     * Mengembalikan teks tambahan untuk pesan flash.
     */
    private function autoSelesaiOnResultLink(Transaksi $transaksi): string
    {
        if (empty(trim((string) $transaksi->url_photos_result)) || $transaksi->process_status === 'Selesai') {
            return '';
        }

        if ($transaksi->status !== 'sudah dibayar') {
            return ' Status pengerjaan belum diubah ke Selesai karena transaksi belum lunas.';
        }

        $transaksi->process_status = 'Selesai';
        return ' Status pengerjaan otomatis menjadi Selesai.';
    }

    private function syncEditingQueueTimestamps(Transaksi $transaksi): void
    {
        $hasResultUrl = !empty(trim((string) $transaksi->url_photos_result));
        $isPostEditingStatus = in_array($transaksi->process_status, ['Proses Cetak', 'Selesai'], true);

        if ($hasResultUrl || $isPostEditingStatus) {
            $transaksi->editing_completed_at = $transaksi->editing_completed_at ?? now();
            return;
        }

        $transaksi->editing_completed_at = null;

        if ($transaksi->process_status === 'Proses Edit') {
            $transaksi->editing_queued_at = $transaksi->editing_queued_at ?? now();
            return;
        }

        if (!in_array($transaksi->edit_selection_status, [
            Transaksi::EDIT_SELECTION_SUBMITTED,
            Transaksi::EDIT_SELECTION_APPROVED,
        ], true)) {
            $transaksi->editing_queued_at = null;
        }
    }

    public function destroy(string $id)
    {
        $this->authorizeAdmin();
        $transaksi = Transaksi::findOrFail($id);

        DB::transaction(function () use ($transaksi) {
            // pembayaran ber-FK RESTRICT ke transaksi, jadi riwayat pembayaran transaksi ini
            // dihapus dulu agar uang masuk transaksi yang dihapus tidak ikut terhitung di pendapatan.
            Pembayaran::where('transaksi_id', $transaksi->transaction_id)->delete();

            // Hapus juga data pemasukan terkait (Balance otomatis berkurang lewat event Expense)
            $this->deleteIncome($transaksi);

            $transaksi->delete();
        });

        return back()->with('success', 'Deleted');
    }

    public function viewSelectForEdit(Transaksi $transaksi)
    {
        try {
            $transaksi->load(['packet.product', 'packet.printOptions', 'packet.additionalDefaults.additional', 'additionals']);
            return view('user.transaction.select-photo', ['transaksi' => $transaksi]);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
    
    public function handleSelectForEditUser(Request $request, Transaksi $transaksi) { /* ... */ }
    public function viewSelectionsForAdmin(Transaksi $transaksi, Request $request) { /* ... */ }

    public function downloadInvoice(Transaksi $transaksi)
    {
        $this->authorizeAccess($transaksi);
        if ($transaksi->status != "sudah dibayar") {
            return back()->with('error', 'Only paid transactions can download invoices');
        }
        $transaksi->load('packet.product', 'packet.additionalDefaults.additional', 'packet.printOptions', 'additionals');
        $editingEstimate = app(EditingQueueService::class)->getReceiptEstimation($transaksi);
        $data = [
            'transaksi' => $transaksi,
            'editingEstimate' => $editingEstimate,
            'paymentStatusConfig' => ['belum dibayar' => 'Unpaid', 'dp' => 'Down Payment', 'sudah dibayar' => 'Paid'],
            'processStatusConfig' => ['Pelanggan Belum Foto' => 'Not Photographed', 'Pelanggan Pilih Foto' => 'Selecting Photos', 'Proses Edit' => 'Editing', 'Proses Cetak' => 'Printing', 'Selesai' => 'Completed'],
            'company' => ['name' => 'Yunas Studio', 'address' => 'Jalan Lingkar Selatan, Sukabumi', 'logo' => public_path('assets/images/yunas_dark.png')]
        ];
        $pdf = Pdf::loadView('invoices.template', $data);
        $filename = "invoice_" . str_replace('/','-',$transaksi->receipt_code) . ".pdf";
        return $pdf->download($filename);
    }

    public function printInvoice(Transaksi $transaksi)
    {
        $this->authorizeAdmin();
        $transaksi->load('packet.product', 'packet.additionalDefaults.additional', 'packet.printOptions', 'additionals');
        $editingEstimate = app(EditingQueueService::class)->getReceiptEstimation($transaksi);
        return view('invoices.print-template', [
            'transaksi' => $transaksi,
            'editingEstimate' => $editingEstimate,
        ]);
    }

    // Placeholder methods
    public function downloadAllPhotosAsZip(Transaksi $transaksi) { return back()->with('error', 'Fitur belum diimplementasikan.'); }
    public function downloadSelectedPhotosAsZip(Transaksi $transaksi) { return back()->with('error', 'Fitur belum diimplementasikan.'); }
    public function downloadFolderAsZip(Transaksi $transaksi, $status) { return back()->with('error', 'Fitur belum diimplementasikan.'); }
    public function viewResultPhotos(Transaksi $transaksi) { $this->authorizeAccess($transaksi); return view('user.transaction.result-photo', compact('transaksi')); }
    public function viewSelectForPrint(Transaksi $transaksi) { $this->authorizeAccess($transaksi); return view('user.transaction.manage-print-photo', compact('transaksi')); }
    public function handleSelectForPrint(Request $request, Transaksi $transaksi) { $this->authorizeAccess($transaksi); return redirect()->back()->with('success', 'Saved.'); }

    /** Input "Tanggal Bayar" (datetime-local, zona Asia/Jakarta). Kosong = null (service pakai now()). */
    private function paidAtInput(Request $request, string $key = 'paid_at'): ?Carbon
    {
        $value = $request->input($key);
        return filled($value) ? Carbon::parse($value, config('app.timezone')) : null;
    }

    // --- Helper untuk Pemasukan & Update Balance ---

    private function recordIncome(Transaksi $transaksi)
    {
        $description = "Billed To:\nName: {$transaksi->customer_name}\nPhone: {$transaksi->phone_number}\nInvoice Details:\nTransaction Date: " . $transaksi->created_at->format('d-m-Y');
        $categoryId = ExpenseCategory::where('name', 'Transaction')->first()->id ?? 1;
        
        $balance = Balance::first();

        $existingExpense = Expense::where('name', $transaksi->receipt_code)
                                  ->where('type', 'income')
                                  ->first();

        if ($existingExpense) {
            $difference = $transaksi->total_price - $existingExpense->amount;
            
            if ($difference != 0 && $balance) {
                $balance->amount += $difference;
                $balance->save();
            }

            $existingExpense->update([
                'description' => $description,
                'amount' => $transaksi->total_price,
                'paid_amount' => $transaksi->total_price,
                'remaining_amount' => 0,
                'expense_date' => now(),
            ]);
        } else {
            Expense::create([
                'name' => $transaksi->receipt_code, 
                'type' => 'income',
                'description' => $description,
                'amount' => $transaksi->total_price,
                'paid_amount' => $transaksi->total_price,
                'remaining_amount' => 0,
                'expense_date' => now(),
                'category_id' => $categoryId,
                'is_paid' => true,
            ]);

            if ($balance) {
                $balance->amount += $transaksi->total_price;
                $balance->save();
            }
        }
    }

    /**
     * Pindahkan income yang sudah dicatat webhook (expenses.name = gateway.receipt_code
     * atau gateway.order_id) ke transaksi kasir baru. Balance hanya disesuaikan sebesar
     * selisih nominal. Return false bila tidak ada income gateway.
     */
    private function moveGatewayIncome(Transaksi $transaksi, Gateway $gateway): bool
    {
        $names = array_values(array_unique(array_filter([$gateway->receipt_code, $gateway->order_id])));
        if (empty($names)) {
            return false;
        }

        $incomes = Expense::where('type', 'income')->whereIn('name', $names)
            ->orderBy('id')->lockForUpdate()->get();
        if ($incomes->isEmpty()) {
            return false;
        }
        if ($incomes->count() > 1) {
            Log::warning('moveGatewayIncome: income gateway ganda, hanya yang pertama dipindahkan', [
                'gateway_id' => $gateway->transaction_id,
                'expense_ids' => $incomes->pluck('id')->all(),
            ]);
        }

        // Catatan: model Expense punya event `updated` yang otomatis menyesuaikan balance
        // sebesar selisih amount (Expense::updateBalance). Jadi balance TIDAK diubah manual di sini.
        $incomes->first()->update([
            'name' => $transaksi->receipt_code,
            'description' => "Billed To:\nName: {$transaksi->customer_name}\nPhone: {$transaksi->phone_number}\nInvoice Details:\nTransaction Date: "
                . $transaksi->created_at->format('d-m-Y') . "\nBooking online: {$gateway->order_id}",
            'amount' => $transaksi->total_price,
            'paid_amount' => $transaksi->total_price,
            'remaining_amount' => 0,
            // expense_date sengaja tidak diubah: tanggal uang masuk via Xendit.
        ]);

        return true;
    }

    private function deleteIncome(Transaksi $transaksi)
    {
        $expense = Expense::where('name', $transaksi->receipt_code)
               ->where('type', 'income')
               ->first();

        if ($expense) {
            $expense->delete();
        }
    }

    public function getDefaultAdditionals(Packet $packet)
    {
        return response()->json($packet->combined_defaults);
    }
}