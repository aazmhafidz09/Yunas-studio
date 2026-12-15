@extends('layouts.master')
@section('title')
    Daftar Transaksi
@endsection

@php
    use Illuminate\Support\Str;
@endphp

@section('css')
<style>
    /* Kartu ringkasan: lebar & tinggi seragam dalam satu baris */
    .summary-cards > .col > .card,
    .summary-cards > .col > a.clickable-card { height: 100%; }
    .summary-cards > .col > a.clickable-card { display: block; }
    .summary-cards .card { margin-bottom: 0; height: 100%; }
    .summary-cards .card-body { display: flex; flex-direction: column; justify-content: center; }
</style>
{{-- CSS Section --}}
<style>
    .invoice-modal .modal-dialog { max-width: 800px; }
    .invoice-modal .invoice-header { background-color: #f8f9fa; padding: 2rem; border-bottom: 1px solid #dee2e6; }
    .invoice-modal .invoice-logo { max-height: 60px; }
    .invoice-modal .invoice-details-table th,
    .invoice-modal .invoice-details-table td { border: none; }
    .clickable-price { cursor: pointer; color: inherit; text-decoration: none; }
    .clickable-price:hover { text-decoration: underline; color: #556ee6; }
    .sortable-header { cursor: pointer; position: relative; padding-right: 20px; }
    .sortable-header .sort-icon { position: absolute; right: 5px; top: 50%; transform: translateY(-50%); opacity: 0.4; }
    .sortable-header.active .sort-icon { opacity: 1; color: #556ee6; }
    .advanced-filter-toggler { text-decoration: none; font-size: 0.9em; }
    a.disabled { pointer-events: none; opacity: 0.65; }
    .clickable-card {
        cursor: pointer;
        transition: transform 0.2s;
        display: block;
        color: inherit; 
    }
    .clickable-card:hover {
        transform: scale(1.03);
        color: inherit;
        text-decoration: none;
    }
    /* blur */
    .amount-container {
        position: relative;
        display: inline-block;
    }
    .amount-hidden {
        visibility: hidden;
        position: relative;
    }
    .amount-hidden::after {
        content: '******';
        visibility: visible;
        position: absolute;
        top: 0;
        left: 0;
        display: inline-block;
    }
    .toggle-amount-visibility {
        position: relative;
        z-index: 2;
        cursor: pointer;
        margin-left: 20px;
        color: #556ee6;
    }
    .toggle-amount-visibility:hover {
        color: #4458b8;
    }
    .toggle-amount-visibility.text-white {
        color: #ffffff !important;
    }
    /* Fix for 1920px monitors */
    @media (min-width: 1200px) and (max-width: 1920px) {
        /* 1. Reduce overall font size for the table */
        .table-responsive {
            font-size: 0.85rem;
        }

        /* 2. Tighten padding drastically */
        .table.table-centered th, 
        .table.table-centered td {
            padding: 0.5rem 0.25rem !important; /* Very tight horizontal padding */
            vertical-align: middle;
        }

        /* 3. CUSTOMER COLUMN: Force truncate with ellipsis */
        .table.table-centered td h6 {
            font-size: 0.9rem;
            margin-bottom: 0 !important;
            max-width: 150px;       /* Force max width */
            white-space: nowrap;    /* No wrapping */
            overflow: hidden;       /* Hide overflow */
            text-overflow: ellipsis; /* Add ... */
        }

        /* 4. PRODUCT COLUMN: Allow wrapping so it doesn't push width */
        .table.table-centered td:nth-child(3) { 
            max-width: 180px;       /* Limit width */
            white-space: normal !important; /* ALLOW WRAPPING */
            line-height: 1.2;
        }

        /* 5. DROPDOWNS: Make them smaller and compact */
        .form-select-sm {
            padding-top: 0.1rem;
            padding-bottom: 0.1rem;
            padding-left: 0.4rem;
            font-size: 0.8rem;
            min-width: auto; /* Allow shrinking */
            max-width: 140px; /* Prevent huge dropdowns */
        }

        /* 6. ACTION COLUMN: Reduce gaps and button sizes */
        .table .d-flex.gap-2 {
            gap: 0.25rem !important; /* Reduce gap from 0.5rem to 0.25rem */
        }
        .update-url-btn, .input-selection-btn, .wa-btn-action, .delete-btn, .btn-sm {
            padding: 0.15rem 0.3rem; /* Tiny buttons */
            font-size: 0.75rem;
        }
        
        /* 7. HIDE SCROLLBAR (Slider) if content fits */
        .table-responsive {
            overflow-x: auto;
        }
        /* Optional: Hide scrollbar visually but allow scroll */
        .table-responsive::-webkit-scrollbar {
            height: 4px; /* Make scrollbar very thin */
        }
    }
</style>
@endsection

@section('content')
    @component('common-components.breadcrumb', ['title' => 'Daftar Transaksi', 'pagetitle' => 'Admin', 'breadcrumbs' => [['text' => 'Transaksi', 'url' => '']]])
    @endcomponent

    {{-- Summary Cards Row --}}
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 mb-4 summary-cards">
        <div class="col">
                    <div class="card mini-stats-wid">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="flex-grow-1">
                                    <p class="text-muted fw-medium mb-1">Belum Dibayar</p>
                                    @if(!empty($filterLabel))
                                        <span class="badge bg-warning-subtle text-warning mb-2">{{ str_replace(['(', ')'], '', $filterLabel) }}</span>
                                    @endif
                                    <h4 class="mb-0 text-warning">
                                        <span class="amount-container" data-amount="Rp {{ number_format($totalBelumDibayar, 0, ',', '.') }}">
                                            <span class="amount-value amount-hidden">Rp {{ number_format($totalBelumDibayar, 0, ',', '.') }}</span>
                                            <i class="bx bx-hide toggle-amount-visibility" title="Tampilkan/Sembunyikan Nominal"></i>
                                        </span>
                                    </h4>
                                    <p class="text-muted mb-0 font-size-12 mt-1">dari {{ $countBelumDibayar }} transaksi</p>
                                </div>
                                <div class="flex-shrink-0 align-self-center">
                                    <i class="bx bx-error-circle font-size-24 text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
        <div class="col">
                    <div class="card mini-stats-wid">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="flex-grow-1">
                                    <p class="text-muted fw-medium mb-1">DP (Uang Muka)</p>
                                    @if(!empty($filterLabel))
                                        <span class="badge bg-info-subtle text-info mb-2">{{ str_replace(['(', ')'], '', $filterLabel) }}</span>
                                    @endif
                                    <h4 class="mb-0 text-info">
                                        <span class="amount-container" data-amount="Rp {{ number_format($totalDpPaid, 0, ',', '.') }}">
                                            <span class="amount-value amount-hidden">Rp {{ number_format($totalDpPaid, 0, ',', '.') }}</span>
                                            <i class="bx bx-hide toggle-amount-visibility" title="Tampilkan/Sembunyikan Nominal"></i>
                                        </span>
                                    </h4>
                                    <p class="text-muted mb-0 font-size-12 mt-1">dari {{ $countDp }} transaksi</p>
                                </div>
                                <div class="flex-shrink-0 align-self-center">
                                    <i class="bx bx-time-five font-size-24 text-info"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
        <div class="col">
                    <div class="card mini-stats-wid">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="flex-grow-1">
                                    <p class="text-muted fw-medium mb-1">Lunas</p>
                                    @if(!empty($filterLabel))
                                        <span class="badge bg-success-subtle text-success mb-2">{{ str_replace(['(', ')'], '', $filterLabel) }}</span>
                                    @endif
                                    <h4 class="mb-0 text-success">
                                        <span class="amount-container" data-amount="Rp {{ number_format($totalSudahDibayar, 0, ',', '.') }}">
                                            <span class="amount-value amount-hidden">Rp {{ number_format($totalSudahDibayar, 0, ',', '.') }}</span>
                                            <i class="bx bx-hide toggle-amount-visibility" title="Tampilkan/Sembunyikan Nominal"></i>
                                        </span>
                                    </h4>
                                    <p class="text-muted mb-0 font-size-12 mt-1">dari {{ $countSudahDibayar }} transaksi</p>
                                </div>
                                <div class="flex-shrink-0 align-self-center">
                                    <i class="bx bx-check-circle font-size-24 text-success"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
        <div class="col">
            <a href="javascript:void(0);" id="profit-card-toggler" 
                data-filtered-profit="{{ $totalProfit }}" 
                data-overall-profit="{{ $totalOverallProfit }}" 
                class="clickable-card">
                <div class="card bg-primary">
                    <div class="card-body">
                        <div class="d-flex text-white">
                            <div class="flex-grow-1">
                                <p class="fw-medium text-white mb-1" id="profit-card-title">Total Pendapatan</p>
                                @if(!empty($filterLabel))
                                    <span class="badge bg-white text-primary mb-2">{{ str_replace(['(', ')'], '', $filterLabel) }}</span>
                                @endif
                                <h4 class="mb-0 text-white" id="profit-card-value">
                                    <span class="amount-container" data-amount="Rp {{ number_format($totalProfit, 0, ',', '.') }}">
                                        <span class="amount-value amount-hidden">Rp {{ number_format($totalProfit, 0, ',', '.') }}</span>
                                        <i class="bx bx-hide toggle-amount-visibility text-white" style="cursor: pointer;" title="Tampilkan/Sembunyikan Nominal"></i>
                                    </span>
                                </h4>
                                <small class="mb-0 opacity-75 mt-1 d-block" id="profit-card-subtitle">Klik untuk lihat total keseluruhan</small>
                            </div>
                            <div class="flex-shrink-0 align-self-center">
                                <i class="bx bx-wallet font-size-24"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    
        <div class="col">
    <div class="card mini-stats-wid" role="button" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#todayPaymentsModal" title="Klik untuk lihat rincian pembayaran hari ini">
        <div class="card-body">
            <div class="d-flex">
                <div class="flex-grow-1">
                    <p class="text-muted fw-medium mb-1">Pendapatan Hari Ini</p>
                    <span class="badge bg-primary-subtle text-primary mb-2">Uang masuk {{ now()->format('d M') }}</span>
                    <h4 class="mb-0 text-primary">
                        <span class="amount-container" data-amount="Rp {{ number_format($todayRevenue, 0, ',', '.') }}">
                            <span class="amount-value amount-hidden">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</span>
                            <i class="bx bx-hide toggle-amount-visibility" title="Tampilkan/Sembunyikan Nominal"></i>
                        </span>
                    </h4>
                    <p class="text-muted mb-0 font-size-12 mt-1">
                        @foreach (['dp' => 'DP', 'pelunasan' => 'Pelunasan', 'penuh' => 'Penuh'] as $jenisKey => $jenisLabel)
                            {{ $jenisLabel }} Rp {{ number_format($todayRevenueByJenis[$jenisKey]->total ?? 0, 0, ',', '.') }} ({{ $todayRevenueByJenis[$jenisKey]->n ?? 0 }}){{ !$loop->last ? ' ·' : '' }}
                        @endforeach
                    </p>
                    @if ($todayRevenueByMetode->isNotEmpty())
                        <p class="text-muted mb-0 font-size-12">
                            @foreach ($todayRevenueByMetode as $m)
                                {{ \App\Models\Pembayaran::metodeLabel($m->metode) }} Rp {{ number_format($m->total, 0, ',', '.') }}{{ !$loop->last ? ' ·' : '' }}
                            @endforeach
                        </p>
                    @endif
                </div>
                <div class="flex-shrink-0 align-self-center">
                    <i class="bx bx-calculator font-size-24 text-primary"></i>
                </div>
            </div>
        </div>
    </div>
        </div>
    </div>

    {{-- Interactive Filter Card --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('transaksi.index') }}" method="GET" id="filterForm">
                        {{-- Hidden field to detect manual submission --}}
                        <input type="hidden" name="date_filter_applied" value="1">
                        
                        {{-- SERVER-SIDE FILTER: Hide Completed --}}
                        <input type="hidden" name="hide_completed" id="hide_completed_input" value="{{ request('hide_completed', 0) }}">

                        <div class="row align-items-end">
                            <div class="col-lg-6 col-md-12 mb-3">
                                <label for="search" class="form-label">Cari Transaksi</label>
                                <div class="input-group">
                                    <input type="text" name="search" class="form-control" placeholder="Cari nama pelanggan atau kode invoice..." value="{{ request('search') }}">
                                    <button class="btn btn-primary" type="submit"><i class="bx bx-search-alt-2"></i></button>
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-12 mb-3">
                                <label class="form-label">Quick Filter Waktu</label>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="setQuickFilter('month')">Bulan Ini</button>
                                    <button type="button" class="btn btn-outline-info btn-sm" onclick="setQuickFilter('today')">Hari Ini</button>
                                    <button type="button" class="btn btn-outline-success btn-sm" onclick="setQuickFilter('year')">Tahun Ini</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setQuickFilter('all')">Semua Waktu</button>
                                </div>
                            </div>
                        </div>
                        <div class="mt-2">
                             <a class="advanced-filter-toggler" data-bs-toggle="collapse" href="#advancedFilters" role="button" aria-expanded="false" aria-controls="advancedFilters">
                                <i class="bx bx-slider-alt me-1"></i> Filter Lanjutan
                            </a>
                        </div>

                        @php
                            $isAdvancedFilterActive = request()->filled('payment_status') || request()->filled('process_status') || request()->filled('packet_id') || request()->filled('start_date') || request()->filled('end_date');
                        @endphp

                        <div class="collapse {{ $isAdvancedFilterActive ? 'show' : '' }}" id="advancedFilters">
                            <hr>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="payment_status" class="form-label">Status Pembayaran</label>
                                    <select class="form-select" name="payment_status" id="payment_status" onchange="this.form.submit()">
                                        <option value="">Semua</option>
                                        @foreach($paymentStatuses as $status)
                                            <option value="{{ $status }}" {{ request('payment_status') == $status ? 'selected' : '' }}>
                                                {{ $status == 'dp' ? 'DP (Uang Muka)' : ($status == 'sudah dibayar' ? 'Lunas' : 'Belum Dibayar') }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="process_status" class="form-label">Status Pengerjaan</label>
                                    <select class="form-select" name="process_status" id="process_status" onchange="this.form.submit()">
                                        <option value="">Semua</option>
                                        @foreach($processStatuses as $status)
                                            <option value="{{ $status }}" {{ request('process_status') == $status ? 'selected' : '' }}>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="packet_id" class="form-label">Paket</label>
                                    <select class="form-select" name="packet_id" id="packet_id" onchange="this.form.submit()">
                                        <option value="">Semua Paket</option>
                                        @foreach($packetsForFilter as $productName => $packets)
                                            <optgroup label="{{ $productName }}">
                                                @foreach($packets as $packet)
                                                    <option value="{{ $packet->id }}" {{ request('packet_id') == $packet->id ? 'selected' : '' }}>
                                                        {{ $packet->name }} - {{ $productName }}
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 mt-3">
                                    <label class="form-label mb-0">Rentang Tanggal</label>
                                </div>
                                <div class="col-md-6">
                                    <label for="start_date" class="form-label small text-muted">Dari</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date" value="{{ request('start_date') }}">
                                </div>
                                <div class="col-md-6">
                                    <label for="end_date" class="form-label small text-muted">Sampai</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date" value="{{ request('end_date') }}" onchange="this.form.submit()">
                                </div>
                            </div>
                            
                            <div class="row mt-3">
                                <div class="col-12 d-flex flex-wrap justify-content-end gap-2">
                                     <a href="{{ route('transaksi.index') }}" class="btn btn-secondary btn-sm"><i class="bx bx-reset me-1"></i> Reset Semua Filter</a>
                                     @if(auth()->user()->isAdmin() || auth()->user()->isKasir())
                                         <button type="button" class="btn btn-success btn-sm" onclick="exportTransaksiExcel()"
                                                 title="Export transaksi sesuai rentang tanggal Dari – Sampai">
                                             <i class="mdi mdi-microsoft-excel me-1"></i> Export Excel
                                         </button>
                                     @endif
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <a href="{{ route('transaksi.create') }}" class="btn btn-success waves-effect waves-light"><i class="mdi mdi-plus me-2"></i> Tambah Transaksi Baru</a>
                                <button type="button" class="btn btn-primary waves-effect waves-light" data-bs-toggle="modal" data-bs-target="#lunasiBookingModal"><i class="bx bx-link me-1"></i> Lunasi Booking Online</button>
                                
                                {{-- BUTTON: HIDE/SHOW COMPLETED (Server Side Trigger) --}}
                                <button type="button" id="hide-completed-server-btn" class="btn {{ request('hide_completed') == '1' ? 'btn-info' : 'btn-secondary' }} waves-effect waves-light">
                                    @if(request('hide_completed') == '1')
                                        <i class="bx bx-show me-1"></i> Tampilkan Selesai
                                    @else
                                        <i class="bx bx-hide me-1"></i> Sembunyikan Selesai
                                    @endif
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-centered table-nowrap mb-0">
                            <thead class="table-light">
                                <tr>
                                    @php
                                        function sortable_header($label, $column, $request) {
                                            $sortBy = $request->input('sort_by');
                                            $sortDirection = $request->input('sort_direction', 'asc');
                                            $isActive = ($sortBy === $column);
                                            $newDirection = ($isActive && $sortDirection === 'asc') ? 'desc' : 'asc';
                                            $icon = $isActive ? ($sortDirection === 'asc' ? 'bx-sort-up' : 'bx-sort-down') : 'bx-sort';
                                            $url = $request->fullUrlWithQuery(['sort_by' => $column, 'sort_direction' => $newDirection]);
                                            return '<a href="' . $url . '" class="text-dark sortable-header' . ($isActive ? ' active' : '') . '">' . $label . '<i class="bx ' . $icon . ' sort-icon"></i></a>';
                                        }
                                    @endphp
                                    <th>No</th>
                                    <th>Pelanggan</th>
                                    <th>DP</th>
                                    <th>Tipe Pembayaran</th>
                                    <th>Produk</th>
                                    <th>{!! sortable_header('Total Biaya', 'total_price', request()) !!}</th>
                                    <th>{!! sortable_header('Tanggal Dibuat', 'created_at', request()) !!}</th>
                                    <th>Status Pembayaran</th>
                                    <th>Status Pengerjaan</th>
                                    <th>Detail</th>
                                    <th style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $paymentStatusConfig = [
                                        'belum dibayar' => ['label' => 'Belum Dibayar', 'icon' => '🟡', 'class' => 'bg-warning-subtle text-warning-emphasis'],
                                        'dp' => ['label' => 'DP (Uang Muka)', 'icon' => '🔵', 'class' => 'bg-info-subtle text-info-emphasis'],
                                        'sudah dibayar' => ['label' => 'Lunas', 'icon' => '🟢', 'class' => 'bg-success-subtle text-success-emphasis'],
                                    ];
                                    
                                    $processStatusConfig = [
                                        'Pelanggan Belum Foto' => ['icon' => '📷❌', 'class' => 'bg-light text-dark'],
                                        'Pelanggan Pilih Foto' => ['icon' => '🖼️', 'class' => 'bg-info-subtle text-info-emphasis'],
                                        'Proses Edit' => ['icon' => '✏️', 'class' => 'bg-primary-subtle text-primary-emphasis'],
                                        'Proses Cetak' => ['icon' => '🖨️', 'class' => 'bg-warning-subtle text-warning-emphasis'],
                                        'Selesai' => ['icon' => '✅', 'class' => 'bg-success-subtle text-success-emphasis']
                                    ];

                                    // Satu sumber: App\Models\Pembayaran::PAYMENT_TYPES
                                    $paymentTypes = ['none' => 'None'] + \App\Models\Pembayaran::PAYMENT_TYPES;
                                @endphp
                                @forelse($transactions as $transaksi)
                                    @php
                                        // Relasi pembayaran sudah difilter aktif (tidak void) & urut paid_at di controller.
                                        $dpPayments = $transaksi->pembayaran->where('jenis', 'dp');
                                        $lunasPayment = $transaksi->status === 'sudah dibayar'
                                            ? $transaksi->pembayaran->whereIn('jenis', ['pelunasan', 'penuh'])->sortByDesc('paid_at')->first()
                                            : null;
                                        $sisaBayar = max(0, (float) $transaksi->total_price - (float) $transaksi->pembayaran->sum('amount'));
                                    @endphp
                                    <tr data-process-status="{{ $transaksi->process_status }}" data-payment-status="{{ $transaksi->status }}">
                                        <td>
                                            <h6 class="mb-1">{{ $loop->iteration }}</h6>
                                            
                                        </td>
                                        <td>
                                            <h6 class="mb-1">{{ $transaksi->customer_name }}</h6>
                                            <div class="text-muted" style="font-size: 0.85em;">
                                                <i class="bx bx-phone text-secondary me-1"></i>
                                                {{ $transaksi->phone_number }}
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <h6 class="mb-1">{{" Rp " . number_format($transaksi->dp_amount ?? 0, 0, ',', '.') }}</h6>
                                            @if ($dpPayments->isNotEmpty())
                                                <small class="text-muted d-block" title="Tanggal DP dibayar">
                                                    <i class="bx bx-time-five"></i> {{ $dpPayments->first()->paid_at->format('d M Y, H:i') }}
                                                    @if ($dpPayments->count() > 1) <span class="badge bg-light text-dark">+{{ $dpPayments->count() - 1 }} DP</span> @endif
                                                </small>
                                            @endif
                                            @if ($lunasPayment)
                                                <small class="text-success d-block" title="Tanggal lunas">
                                                    <i class="bx bx-check-circle"></i> Lunas: {{ $lunasPayment->paid_at->format('d M Y, H:i') }}
                                                </small>
                                            @elseif ($transaksi->status !== 'sudah dibayar' && $sisaBayar > 0)
                                                <small class="text-danger d-block" title="Sisa yang belum dibayar">
                                                    <i class="bx bx-wallet"></i> Sisa: Rp {{ number_format($sisaBayar, 0, ',', '.') }}
                                                </small>
                                            @endif
                                        </td>

                                        {{-- Payment Type Column --}}
                                        <td>
                                            <form action="{{ route('transaksi.update-status', $transaksi->transaction_id) }}" method="POST">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="field" value="payment_type">
                                                <select name="value" class="form-select form-select-sm" onchange="this.form.submit()">
                                                     @if (!array_key_exists($transaksi->payment_type, $paymentTypes))
                                                         {{-- nilai lama di luar daftar baku: tampilkan apa adanya, tidak bisa dipilih ulang --}}
                                                         <option value="{{ $transaksi->payment_type }}" selected disabled>{{ \App\Models\Pembayaran::metodeLabel($transaksi->payment_type) }}</option>
                                                     @endif
                                                     @foreach ($paymentTypes as $val => $label)
                                                         <option value="{{ $val }}" {{ $transaksi->payment_type == $val ? 'selected' : '' }}>
                                                             {{ $label }}
                                                         </option>
                                                     @endforeach
                                                </select>
                                            </form>
                                        </td>

                                        <td>
                                            <span class="fw-bold">{{ $transaksi->packet->product->name ?? 'N/A' }}</span>
                                            @if($transaksi->packet && $transaksi->packet->product)
                                                <br>
                                                <small class="text-muted">{{ $transaksi->packet->name }}</small>
                                            @endif
                                        </td>
                                        <td class="fw-bold"><a href="javascript:void(0);" class="clickable-price" data-bs-toggle="modal" data-bs-target="#detailModal{{ $transaksi->transaction_id }}">Rp {{ number_format($transaksi->total_price, 0, ',', '.') }}</a></td>
                                        <td>{{ $transaksi->created_at->format('d M Y, H:i') }}</td>
                                        <td>
                                            {{-- Payment Status Dropdown with Modal Trigger --}}
                                            <form action="{{ route('transaksi.update-status', $transaksi->transaction_id) }}" method="POST" class="status-update-form">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="field" value="status">
                                                <select name="value" 
                                                        class="form-select form-select-sm payment-status-select {{ $paymentStatusConfig[$transaksi->status]['class'] ?? '' }}" 
                                                        data-transaction-id="{{ $transaksi->transaction_id }}"
                                                        data-current-status="{{ $transaksi->status }}"
                                                        data-current-payment-type="{{ $transaksi->payment_type }}">
                                                    @foreach ($paymentStatusConfig as $statusKey => $config)
                                                        <option value="{{ $statusKey }}" {{ $transaksi->status == $statusKey ? 'selected' : '' }}>
                                                            {{ $config['icon'] }} {{ $config['label'] }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            <form action="{{ route('transaksi.update-status', $transaksi->transaction_id) }}" method="POST">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="field" value="process_status">
                                                <select name="value" id="process-status-select-{{ $transaksi->transaction_id }}" class="form-select form-select-sm {{ $processStatusConfig[$transaksi->process_status]['class'] ?? '' }}" onchange="this.form.submit()">
                                                     @foreach ($processStatusConfig as $status => $config)
                                                         <option value="{{ $status }}" 
                                                            {{ $transaksi->process_status == $status ? 'selected' : '' }}>
                                                             {{ $config['icon'] }} {{ $status }}
                                                         </option>
                                                     @endforeach
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-primary btn-sm btn-rounded" data-bs-toggle="modal" data-bs-target="#detailModal{{ $transaksi->transaction_id }}">Lihat</button>
                                        </td>
                                        <td>
                                           <div class="d-flex align-items-center gap-2">
                                                <button type="button" class="btn btn-sm btn-info update-url-btn" 
                                                        data-id="{{ $transaksi->transaction_id }}"
                                                        data-field="url_images"
                                                        data-value="{{ $transaksi->url_images }}"
                                                        data-bs-toggle="tooltip" title="Input Link Galeri (Pemilihan Foto)">
                                                    <i class="mdi mdi-image-multiple"></i>
                                                </button>

                                                <button type="button" class="btn btn-sm btn-secondary update-url-btn"
                                                        data-id="{{ $transaksi->transaction_id }}"
                                                        data-field="url_photos_result"
                                                        data-value="{{ $transaksi->url_photos_result }}"
                                                        data-bs-toggle="tooltip" title="Input Link Hasil Akhir">
                                                    <i class="bx bx-check-double"></i>
                                                </button>

                                                @php
                                                    $canInputSelections = !empty($transaksi->url_images);
                                                    $tooltipMessage = $canInputSelections ? "Input Pilihan Foto (Paste WA)" : "Isi Link Galeri Terlebih Dahulu";
                                                    $existingText = "";
                                                    if($transaksi->select_edit_photo) $existingText .= "*DAFTAR FOTO EDIT*\n" . $transaksi->select_edit_photo . "\n\n";
                                                    if($transaksi->select_print_photo) $existingText .= "*DAFTAR FOTO CETAK*\n" . $transaksi->select_print_photo;
                                                @endphp
                                                <button type="button" class="btn btn-sm btn-warning input-selection-btn"
                                                        data-id="{{ $transaksi->transaction_id }}"
                                                        data-existing-text="{{ $existingText }}"
                                                        data-bs-toggle="tooltip" title="{{ $tooltipMessage }}">
                                                    <i class="bx bx-list-check"></i>
                                                </button>
                                                
                                                <a href="{{ route('transaksi.edit', $transaksi->transaction_id) }}" class="text-primary" data-bs-toggle="tooltip" title="Edit Transaksi"><i class="uil uil-pen font-size-18"></i></a>

                                                <form id="delete-form-{{ $transaksi->transaction_id }}" action="{{ route('transaksi.destroy', $transaksi->transaction_id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-link text-danger p-0 delete-btn" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#confirmDeleteModal" 
                                                            data-form-id="delete-form-{{ $transaksi->transaction_id }}"
                                                            data-bs-toggle="tooltip" title="Hapus Transaksi">
                                                        <i class="uil uil-trash-alt font-size-18"></i>
                                                    </button>
                                                </form>

                                                @if(!empty($transaksi->phone_number) && $transaksi->user)
                                                    @php
                                                        $hasPrint = $transaksi->hasPrintableItems();
                                                        $linkFinal = $transaksi->url_photos_result ? $transaksi->url_photos_result : "[Link Belum Diisi]";
                                                        $packetName = $transaksi->packet->name ?? 'N/A';
                                                        $productName = $transaksi->packet->product->name ?? 'N/A';
                                                        
                                                        $backupNote = "Catatan Penting:\nMohon segera unduh dan backup foto Anda. Link drive akan kadaluarsa/dihapus dalam 14 hari. Pemilihan edit Foto maks 3 Hari.";
                                                        $backupNoteSelesai = "Catatan Penting:\nMohon segera unduh dan backup foto Anda. Link drive akan kadaluarsa/dihapus dalam 30 hari.";
                                                        $detailPaket = "Detail Paket:\n*{$productName} - {$packetName}*";

                                                        if ($hasPrint) {
                                                            $pesanSelesai = "Halo Kak *{$transaksi->customer_name}*, kabar gembira! Foto Anda telah selesai dicetak & diedit.\n\n{$detailPaket}\n\nBerikut link softfile foto finalnya:\n{$linkFinal}\n\n{$backupNoteSelesai}\n\nRincian pesanan atas:\nNama : {$transaksi->customer_name}\nNo. Nota : {$transaksi->receipt_code}\n\nSilakan ambil hasil cetak di studio kami. Terima kasih!\n\nJika kakak berkenan, boleh beri rating layanan kami di sini : https://g.page/r/CR-YHaNKJ2C_EBM/review";
                                                        } else {
                                                            $pesanSelesai = "Halo Kak *{$transaksi->customer_name}*, kabar gembira! Foto Anda telah selesai diedit.\n\n{$detailPaket}\n\nBerikut link softfile foto finalnya:\n{$linkFinal}\n\n{$backupNoteSelesai}\n\nRincian pesanan atas:\nNama : {$transaksi->customer_name}\nNo. Nota : {$transaksi->receipt_code}\n\nTerima kasih telah mempercayakan momennya di Yunas Studio!\n\nJika kakak berkenan, boleh beri rating layanan kami di sini : https://g.page/r/CR-YHaNKJ2C_EBM/review";
                                                        }

                                                        $nextStatus = '';

                                                        $waMessages = [
                                                            'Pelanggan Belum Foto' => "Halo kak {$transaksi->customer_name}, jadwal foto belum terlaksana. Hubungi kami untuk info lebih lanjut.",
                                                            'Proses Edit' => "Halo Kak *{$transaksi->customer_name}*, kabar gembira! Proses editing foto kakak sudah selesai.\n\n{$detailPaket}\n\nBerikut link hasil fotonya:\n{$linkFinal}\n\n{$backupNoteSelesai}\n\nSilakan dicek ya kak. Jika sudah sesuai, kami akan lanjut ke proses selanjutnya (Cetak/Selesai). Terima kasih!",
                                                            'Proses Cetak' => "Halo Kak *{$transaksi->customer_name}*, Proses cetak foto kakak sudah selesai.\n\n{$detailPaket}\n\nHasil cetak sudah bisa diambil di studio ya kak.\n\nRincian pesanan:\nNo. Nota : {$transaksi->receipt_code}\n\nTerima kasih!",
                                                            'Selesai' => $pesanSelesai
                                                        ];

                                                        if ($transaksi->process_status === 'Pelanggan Pilih Foto') {
                                                            $maxEdit = $transaksi->retouch_limit;
                                                            $maxEditText = $maxEdit > 0 ? "maksimal {$maxEdit} foto" : "sesuai paket";

                                                            $printList = "";
                                                            if ($transaksi->packet && $transaksi->packet->combined_defaults) {
                                                                foreach ($transaksi->packet->combined_defaults as $item) {
                                                                    if (preg_match("/cetak|print/i", $item->name) && !preg_match('/(non|tanpa)\s*cetak/i', $item->name)) {
                                                                        for ($q = 0; $q < $item->quantity; $q++) {
                                                                            $printList .= "- {$item->name} : \n";
                                                                        }
                                                                    }
                                                                }
                                                            }
                                                            if ($transaksi->additionals) {
                                                                foreach ($transaksi->additionals as $additional) {
                                                                    if (preg_match("/cetak|print/i", $additional->name) && !preg_match('/(non|tanpa)\s*cetak/i', $additional->name)) {
                                                                        for ($q = 0; $q < $additional->pivot->quantity; $q++) {
                                                                            $printList .= "- (Extra) {$additional->name} : \n";
                                                                        }
                                                                    }
                                                                }
                                                            }
                                                            // Pemilihan foto edit sekarang dilakukan pelanggan langsung di website (menu Foto)
                                                            $linkPilihFoto = route('user.foto.index', ['transaksi_id' => $transaksi->transaction_id, 'type' => 'raw']);
                                                            $loginUsername = $transaksi->user->username ?? $transaksi->phone_number;

                                                            $pesanPilih = "Halo kak *{$transaksi->customer_name}*, Terima kasih sudah mempercayakan momennya di Yunas Studio.\n\n"
                                                                . "Detail Paket:\n*{$productName} - {$packetName}*\n"
                                                                . "No. Nota : {$transaksi->receipt_code}\n\n"
                                                                . "Foto kakak sudah siap dipilih! Pemilihan foto untuk diedit sekarang dilakukan langsung melalui website Yunas Studio.\n\n"
                                                                . "*CARA MEMILIH FOTO EDIT ({$maxEditText})*\n"
                                                                . "1. Buka link berikut:\n{$linkPilihFoto}\n"
                                                                . "2. Login menggunakan:\n"
                                                                . "   Username : {$loginUsername}\n"
                                                                . "   Password : nomor HP kakak (jika belum pernah diganti)\n"
                                                                . "3. Buka menu *Foto*, pilih nota *{$transaksi->receipt_code}*, lalu pilih kategori *Foto Mentah*.\n"
                                                                . "4. Tekan tombol *Pilih untuk Diedit* pada foto yang kakak inginkan ({$maxEditText}). Tekan *Batal Pilih* jika ingin mengganti foto.\n"
                                                                . "5. Jika sudah selesai, tekan tombol *Ajukan ke Admin*.\n"
                                                                . "6. Admin akan memeriksa pilihan kakak. Status persetujuan bisa dilihat di menu *Foto*. Jika ada yang perlu diganti, admin akan memberi tahu alasannya dan kakak bisa memilih ulang.\n\n";

                                                            if (!empty($printList)) {
                                                                $pesanPilih .= "*DAFTAR FOTO CETAK*\nUntuk foto yang akan dicetak, mohon balas pesan ini dengan mengisi nama fotonya (misal : YNSFXXX):\n{$printList}\n";
                                                            }

                                                            if ($transaksi->url_images) {
                                                                $pesanPilih .= "Link Google Drive untuk mengunduh & backup semua foto:\n{$transaksi->url_images}\n\n";
                                                            }

                                                            $waMessages['Pelanggan Pilih Foto'] = $pesanPilih . "{$backupNote}\n\nTerima kasih";
                                                        }

                                                        $waTooltip = "Kirim WhatsApp";
                                                        if($transaksi->process_status == 'Pelanggan Belum Foto') $waTooltip = "Ingatkan Jadwal Foto";
                                                        elseif($transaksi->process_status == 'Pelanggan Pilih Foto') $waTooltip = "Kirim Link Pilih Foto";
                                                        elseif($transaksi->process_status == 'Proses Edit') $waTooltip = "Info Selesai Edit";
                                                        elseif($transaksi->process_status == 'Proses Cetak') $waTooltip = "Info Selesai Cetak (Ambil di Studio)";
                                                        elseif($transaksi->process_status == 'Selesai') $waTooltip = "Info Pengambilan Foto";

                                                        $waLink = null;
                                                        if (isset($waMessages[$transaksi->process_status])) {
                                                            $waMessage = $waMessages[$transaksi->process_status];
                                                            $phoneNumber = preg_replace('/\D/', '', $transaksi->phone_number);
                                                            if (strpos($phoneNumber, '0') === 0) {
                                                                $phoneNumber = '62' . substr($phoneNumber, 1);
                                                            }
                                                            $waLink = "https://api.whatsapp.com/send?phone={$phoneNumber}&text=" . urlencode($waMessage);
                                                        }
                                                    @endphp
                                                    @if(isset($waLink))
                                                        <a href="{{ $waLink }}" target="_blank" 
                                                           class="btn btn-sm btn-success wa-btn-action" 
                                                           data-bs-toggle="tooltip" 
                                                           title="{{ $waTooltip }}"
                                                           data-transaction-id="{{ $transaksi->transaction_id }}"
                                                           data-next-status="{{ $nextStatus ?? '' }}">
                                                           <i class="uil uil-whatsapp"></i>
                                                        </a>
                                                    @endif
                                                @endif
                                           </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="11" class="text-center text-muted py-4">Data transaksi tidak ditemukan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    {{-- Pagination --}}
                    <div class="row mt-4">
                        <div class="col-sm-6 d-flex align-items-center">
                            <div>
                                <p class="mb-sm-0">Menampilkan {{ $transactions->firstItem() }} sampai {{ $transactions->lastItem() }} dari {{ $transactions->total() }} data</p>
                            </div>
                            <div class="ms-3">
                                <form method="GET" action="{{ route('transaksi.index') }}" class="d-flex align-items-center">
                                    {{-- Preserve all current filters including hide_completed --}}
                                    @foreach (request()->except(['per_page', 'page']) as $key => $value)
                                        <input type="hidden" name="{{ $key }}" value="{{ is_array($value) ? http_build_query($value) : $value }}">
                                    @endforeach
                                    <label for="per_page" class="form-label me-2 mb-0">Tampil:</label>
                                    <select name="per_page" id="per_page" class="form-select form-select-sm" style="width: 70px;" onchange="this.form.submit()">
                                        @foreach($perPageOptions as $option)
                                            <option value="{{ $option }}" {{ request('per_page', 10) == $option ? 'selected' : '' }}>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="float-sm-end">
                                {{ $transactions->withQueryString()->links() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Details, Delete Confirmation, Payment Action Modal --}}
    @foreach($transactions as $transaksi)
        <div id="detailModal{{ $transaksi->transaction_id }}" class="modal fade invoice-modal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body">
                        <div class="invoice-content" id="invoiceContent{{ $transaksi->transaction_id }}">
                            <div class="invoice-header text-center"><div class="mb-3"><img src="{{ URL::asset('/assets/images/yunas_dark.png') }}" alt="logo" class="invoice-logo"/></div><p class="text-muted mb-0">Jalan Lingkar Selatan, Sukabumi</p></div>
                            <div class="p-4">
                                <div class="row"><div class="col-md-6"><h5 class="font-size-16">Ditagihkan Kepada:</h5><p class="mb-1">{{ $transaksi->customer_name }}</p>@if($transaksi->phone_number)<p class="mb-1 text-muted">{{ $transaksi->phone_number }}</p>@endif @if($transaksi->user)<p class="mb-1 text-muted"><i class="mdi mdi-account-circle-outline me-1"></i> Akun User: {{ $transaksi->user->name }}</p>@endif</div><div class="col-md-6 text-md-end"><h5 class="font-size-16">Rincian Invoice:</h5><p class="mb-1"><strong>No. Invoice:</strong> {{ $transaksi->receipt_code }}</p><p class="mb-1"><strong>Tanggal Transaksi:</strong> {{ $transaksi->created_at->format('d M Y, H:i') }}</p><p class="mb-1"><strong>Status Pembayaran:</strong> {{ $paymentStatusConfig[$transaksi->status]['label'] ?? ucwords($transaksi->status) }}</p>
                                <p class="mb-1"><strong>Tipe Pembayaran:</strong> {{ $transaksi->payment_type == 'none' ? '-' : $transaksi->payment_type }}</p>
                                <p class="mb-1"><strong>Status Pengerjaan:</strong> {{ $transaksi->process_status }}</p>
                                @php $modalEditEst = app(\App\Services\EditingQueueService::class)->getReceiptEstimation($transaksi, $editingQueueSchedule ?? null); @endphp
                                <p class="mb-1"><strong>Estimasi Hasil Edit:</strong> {{ $modalEditEst['label'] }}</p></div></div>
                                <div class="py-2 mt-3"><h3 class="font-size-15 fw-bold">Ringkasan Pesanan</h3></div>
                                <div class="table-responsive">
                                    <table class="table table-nowrap">
                                        <thead class="table-light"><tr><th style="width: 70px;">No.</th><th>Item</th><th class="text-end">Harga</th><th class="text-center">Jml</th><th class="text-end">Total</th></tr></thead>
                                        <tbody>
                                            @if($transaksi->packet)
                                                <tr>
                                                    <td>1</td>
                                                    <td><h5 class="font-size-15 mb-0">{{ $transaksi->packet->name }}</h5><span class="text-muted">{{ $transaksi->packet->product->name ?? '' }}</span></td>
                                                    <td class="text-end">Rp {{ number_format($transaksi->packet->price, 0, ',', '.') }}</td>
                                                    <td class="text-center">1</td>
                                                    <td class="text-end">Rp {{ number_format($transaksi->packet->price, 0, ',', '.') }}</td>
                                                </tr>
                                            @endif
                                            @if($transaksi->packet && $transaksi->packet->printOptions->isNotEmpty())
                                                <tr><td colspan="5" class="pt-3 pb-0"><strong class="text-muted small">Cetak Termasuk:</strong></td></tr>
                                                @foreach($transaksi->packet->printOptions as $printOption)
                                                    <tr class="bg-light">
                                                        <td><i class="mdi mdi-circle-small text-muted"></i></td>
                                                        <td>
                                                            <span class="text-dark">Include Cetak {{ $printOption->name }}</span>
                                                        </td>
                                                        <td class="text-end text-muted small">(Included)</td>
                                                        <td class="text-center">{{ $printOption->pivot->quantity }}</td>
                                                        <td class="text-end">-</td>
                                                    </tr>
                                                @endforeach
                                            @endif
                                            @if($transaksi->packet && $transaksi->packet->additionalDefaults->isNotEmpty())
                                                <tr><td colspan="5" class="pt-3 pb-0"><strong class="text-muted small">Tambahan Termasuk:</strong></td></tr>
                                                @foreach($transaksi->packet->additionalDefaults as $default)
                                                    <tr>
                                                        <td><i class="mdi mdi-circle-small text-muted"></i></td>
                                                        <td colspan="4">{{ $default->quantity }}x {{ $default->additional->name }}</td>
                                                    </tr>
                                                @endforeach 
                                            @endif
                                            @if($transaksi->additionals->isNotEmpty())
                                                <tr><td colspan="5" class="pt-3 pb-0"><strong class="text-muted small">Item Tambahan:</strong></td></tr>
                                                @foreach($transaksi->additionals as $additional)
                                                    <tr>
                                                        <td><i class="mdi mdi-circle-small text-muted"></td>
                                                        <td><h5 class="font-size-15 mb-0">{{ $additional->name }}</h5><span class="text-muted">Item Tambahan</span></td>
                                                        <td class="text-end">Rp {{ number_format($additional->pivot->price, 0, ',', '.') }}</td>
                                                        <td class="text-center">{{ $additional->pivot->quantity }}</td>
                                                        <td class="text-end">Rp {{ number_format($additional->pivot->price * $additional->pivot->quantity, 0, ',', '.') }}</td>
                                                    </tr>
                                                @endforeach 
                                            @endif
                                            @if($transaksi->referral_code_used)
                                                <tr><td colspan="5" class="pt-3 pb-0"><strong class="text-success small"><i class="mdi mdi-ticket-percent-outline me-1"></i>Bonus Kode Referral:</strong></td></tr>
                                                <tr class="bg-light">
                                                    <td><i class="mdi mdi-gift-outline text-success"></i></td>
                                                    <td>
                                                        <h5 class="font-size-15 mb-0 text-dark">{{ $transaksi->referral_bonus_name ?: 'Bonus Referral' }}</h5>
                                                        <span class="badge bg-soft-success text-success font-size-11">Kode: {{ $transaksi->referral_code_used }}</span>
                                                    </td>
                                                    <td class="text-end text-success fw-semibold">Gratis</td>
                                                    <td class="text-center">1</td>
                                                    <td class="text-end text-success fw-bold">Rp 0 <small class="fw-normal">(Gratis)</small></td>
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-end">
                                    <div class="w-50">
                                        <table class="table table-nowrap invoice-details-table">
                                            <tbody>
                                                <tr><td class="fw-bold">Subtotal</td><td class="text-end">Rp {{ number_format($transaksi->total_price + $transaksi->discount, 0, ',', '.') }}</td></tr>
                                                @if ($transaksi->discount > 0)<tr class="text-danger"><td class="fw-bold">Diskon</td><td class="text-end">- Rp {{ number_format($transaksi->discount, 0, ',', '.') }}</td></tr>@endif
                                                <tr class="border-top"><td class="fw-bold">Total Akhir</td><td class="text-end fw-bold">Rp {{ number_format($transaksi->total_price, 0, ',', '.') }}</td></tr>
                                                
                                                @if($transaksi->status == 'dp' && $transaksi->dp_amount > 0)
                                                    <tr><td class="fw-bold">DP Terbayar</td><td class="text-end">Rp {{ number_format($transaksi->dp_amount, 0, ',', '.') }}</td></tr>
                                                    <tr class="fs-5 bg-light"><td class="fw-bold">Sisa Tagihan</td><td class="text-end fw-bold">Rp {{ number_format($transaksi->total_price - $transaksi->dp_amount, 0, ',', '.') }}</td></tr>
                                                @elseif($transaksi->status == 'sudah dibayar')
                                                    @if($transaksi->dp_amount > 0)
                                                        <tr><td class="fw-bold">DP (Awal)</td><td class="text-end">Rp {{ number_format($transaksi->dp_amount, 0, ',', '.') }}</td></tr>
                                                        <tr><td class="fw-bold">Pelunasan</td><td class="text-end">Rp {{ number_format($transaksi->total_price - $transaksi->dp_amount, 0, ',', '.') }}</td></tr>
                                                    @endif
                                                    <tr class="fs-5 bg-light"><td class="fw-bold">Total Terbayar</td><td class="text-end fw-bold">Rp {{ number_format($transaksi->total_price, 0, ',', '.') }}</td></tr>
                                                @else
                                                     <tr class="fs-5 bg-light"><td class="fw-bold">Total Tagihan</td><td class="text-end fw-bold">Rp {{ number_format($transaksi->total_price, 0, ',', '.') }}</td></tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                @if($transaksi->note)<hr><div class="py-2"><h5 class="font-size-15">Catatan:</h5><p class="text-muted fst-italic">{{ $transaksi->note }}</p></div>@endif
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button><a href="{{ route('transaksi.print-invoice', $transaksi) }}" target="_blank" class="btn btn-primary"><i class="mdi mdi-printer me-1"></i> Cetak Nota</a></div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDeleteModalLabel">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <i class="bx bx-error-circle bx-lg text-danger mb-2"></i>
                        <p>Apakah Anda yakin ingin menghapus transaksi ini?</p>
                        <p class="text-muted">Tindakan ini tidak dapat dibatalkan dan akan menghapus folder foto terkait.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="confirm-delete-btn">Ya, Hapus</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('script')
<script>
    // Export Excel: hanya transaksi dalam rentang tanggal "Dari" – "Sampai" yang sedang dipilih
    function exportTransaksiExcel() {
        const start = document.getElementById('start_date').value;
        const end = document.getElementById('end_date').value;

        if (!start || !end) {
            alert('Silakan isi tanggal "Dari" dan "Sampai" terlebih dahulu.');
            return;
        }
        if (end < start) {
            alert('Tanggal "Sampai" tidak boleh sebelum tanggal "Dari".');
            return;
        }

        const url = new URL(@json(route('transaksi.export')));
        url.searchParams.set('start_date', start);
        url.searchParams.set('end_date', end);
        window.location.href = url.toString();
    }
</script>
<script>
    function setQuickFilter(type) {
        const today = new Date();
        let startDate = '';
        let endDate = '';
        const formatDate = (date) => {
            let d = new Date(date),
                month = '' + (d.getMonth() + 1),
                day = '' + d.getDate(),
                year = d.getFullYear();
            if (month.length < 2) month = '0' + month;
            if (day.length < 2) day = '0' + day;
            return [year, month, day].join('-');
        }
        if (type === 'today') {
            startDate = formatDate(today);
            endDate = formatDate(today);
        } else if (type === 'month') {
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            startDate = formatDate(firstDay);
            endDate = formatDate(lastDay);
        } else if (type === 'year') {
            const firstDay = new Date(today.getFullYear(), 0, 1);
            const lastDay = new Date(today.getFullYear(), 11, 31);
            startDate = formatDate(firstDay);
            endDate = formatDate(lastDay);
        } else if (type === 'all') {
            startDate = '';
            endDate = '';
        }
        document.getElementById('start_date').value = startDate;
        document.getElementById('end_date').value = endDate;
        document.getElementById('filterForm').submit();
    }

// "Sekarang" dalam zona Asia/Jakarta untuk input datetime-local (YYYY-MM-DDTHH:MM),
// tidak bergantung pada timezone perangkat kasir.
window.yunasNowLocal = function () {
    const p = Object.fromEntries(new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
    }).formatToParts(new Date()).map(x => [x.type, x.value]));
    return `${p.year}-${p.month}-${p.day}T${p.hour}:${p.minute}`;
};
window.yunasResetPaidAt = function (input) {
    if (!input) return;
    const now = window.yunasNowLocal();
    input.value = now;
    input.max = now;
};

document.addEventListener('DOMContentLoaded', function () {
    // 1. REPLACED dpAmountModal with paymentActionModal
    const paymentModal = new bootstrap.Modal(document.getElementById('paymentActionModal'));
    const paymentForm = document.getElementById('paymentActionForm');
    const paymentInputContainer = document.getElementById('dp_amount_container');
    const paymentInput = document.getElementById('dp_amount_modal');
    const paymentStatusInput = document.getElementById('payment_status_input');

    // Init URL Modal
    const urlModal = new bootstrap.Modal(document.getElementById('urlModal'));
    const urlForm = document.getElementById('urlForm');
    const urlInput = document.getElementById('url_input');
    const urlLabel = document.getElementById('urlModalLabel');
    const urlFieldInput = document.getElementById('url_field_input');

    // Init Selection Modal
    const selectionModal = new bootstrap.Modal(document.getElementById('inputSelectionModal'));
    const selectionForm = document.getElementById('selectionForm');
    const selectionTextInput = document.getElementById('selection_text_input');

    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    const confirmDeleteModal = document.getElementById('confirmDeleteModal');
    if (confirmDeleteModal) {
        const confirmDeleteBtn = document.getElementById('confirm-delete-btn');
        let formToSubmit = null;

        confirmDeleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const formId = button.getAttribute('data-form-id');
            formToSubmit = document.getElementById(formId);
        });

        confirmDeleteBtn.addEventListener('click', function () {
            if (formToSubmit) {
                formToSubmit.submit();
            }
        });
    }

    // === HIDE COMPLETED BUTTON LOGIC (SERVER SIDE) ===
    const hideCompletedBtn = document.getElementById('hide-completed-server-btn');
    const hideCompletedInput = document.getElementById('hide_completed_input');
    const filterForm = document.getElementById('filterForm');

    if (hideCompletedBtn) {
        hideCompletedBtn.addEventListener('click', function() {
            // Toggle value
            const currentVal = hideCompletedInput.value;
            hideCompletedInput.value = (currentVal == '1') ? '0' : '1';
            // Submit form to reload page with new filter
            filterForm.submit();
        });
    }
    // =================================================

    // 2. UPDATED LOGIC for Payment Status Selection (WITH SKIP CHECK)
    document.querySelectorAll('.payment-status-select').forEach(selectElement => {
        selectElement.addEventListener('change', function (e) {
            const selectedStatus = e.target.value;
            const form = e.target.closest('form');
            
            // Get current state from data attributes
            const currentStatus = this.getAttribute('data-current-status');
            const currentPaymentType = this.getAttribute('data-current-payment-type');

            if (selectedStatus === 'dp') {
                // Case: DP -> Show Amount Input + Payment Type
                paymentForm.action = form.action;
                paymentStatusInput.value = 'dp';
                paymentInputContainer.style.display = 'block';
                paymentInput.required = true;
                paymentModal.show();
            } else if (selectedStatus === 'sudah dibayar') {
                // Case: Lunas
                
                // Modal selalu ditampilkan (juga dari DP -> Lunas) karena kasir perlu mengisi Tanggal Bayar.
                // If not skipped, prepare modal
                paymentForm.action = form.action;
                paymentStatusInput.value = 'sudah dibayar';
                paymentInputContainer.style.display = 'none';
                paymentInput.required = false;
                
                // Pre-select payment type if exists (e.g. from previous state if any)
                if (currentPaymentType && currentPaymentType !== 'none') {
                     const modalSelect = document.getElementById('payment_type_modal');
                     if(modalSelect) modalSelect.value = currentPaymentType;
                }

                paymentModal.show();
            } else {
                // Case: Belum Dibayar -> Submit Immediately
                form.submit();
            }
        });
    });

    // Tanggal Bayar default = sekarang setiap modal dibuka
    document.getElementById('paymentActionModal').addEventListener('show.bs.modal', function () {
        window.yunasResetPaidAt(document.getElementById('paid_at_modal'));
    });
    // Kalau modal ditutup tanpa simpan, kembalikan dropdown ke status semula
    document.getElementById('paymentActionModal').addEventListener('hidden.bs.modal', function () {
        document.querySelectorAll('.payment-status-select').forEach(sel => { sel.value = sel.dataset.currentStatus; });
    });

    // Auto-focus logic for modal
    document.getElementById('paymentActionModal').addEventListener('shown.bs.modal', function () {
        if(paymentInputContainer.style.display !== 'none') {
            paymentInput.focus();
        }
    });

    // Handle Update URL Buttons
    document.querySelectorAll('.update-url-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const transactionId = this.dataset.id;
            const field = this.dataset.field;
            const currentValue = this.dataset.value;
            
            if (field === 'url_images') {
                urlLabel.textContent = 'Update Link Galeri (Pemilihan Foto)';
                urlInput.placeholder = 'https://...';
            } else {
                urlLabel.textContent = 'Update Link Hasil Akhir (Final)';
                urlInput.placeholder = 'https://...';
            }

            urlInput.value = currentValue;
            urlFieldInput.value = field;
            urlForm.action = `/transaksi/${transactionId}/update-status`;
            urlModal.show();
        });
    });

    document.getElementById('urlModal').addEventListener('shown.bs.modal', function () {
        urlInput.focus();
    });

    // Handle Input Selection Button
    document.querySelectorAll('.input-selection-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const transactionId = this.dataset.id;
            const existingText = this.dataset.existingText;
            
            document.getElementById('selection_text_input').value = existingText;
            document.getElementById('selectionForm').action = `/transaksi/${transactionId}/update-selections`;
            
            selectionModal.show();
        });
    });

    // Handle WA Button Auto Update
    document.addEventListener('click', function(e) {
        if (e.target.closest('.wa-btn-action')) {
            const btn = e.target.closest('.wa-btn-action');
            const nextStatus = btn.dataset.nextStatus;
            const transactionId = btn.dataset.transactionId;

            if (nextStatus) {
                setTimeout(() => {
                    const select = document.getElementById(`process-status-select-${transactionId}`);
                    if (select) {
                        select.value = nextStatus;
                        select.form.submit();
                    }
                }, 1000); 
            }
        }
    });

    const profitCard = document.getElementById('profit-card-toggler');
    if (profitCard) {
        const titleEl = document.getElementById('profit-card-title');
        const valueEl = document.getElementById('profit-card-value');
        const subtitleEl = document.getElementById('profit-card-subtitle');

        const filteredProfit = parseFloat(profitCard.dataset.filteredProfit);
        const overallProfit = parseFloat(profitCard.dataset.overallProfit);
        
        let isShowingFiltered = true;

        const formatter = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        });

        profitCard.addEventListener('click', function(event) {
            if (event.target.classList.contains('toggle-amount-visibility')) return;

            event.preventDefault(); 
            isShowingFiltered = !isShowingFiltered;

            const amountContainer = valueEl.querySelector('.amount-container');
            const amountValue = amountContainer.querySelector('.amount-value');

            if (isShowingFiltered) {
                titleEl.textContent = 'Total Pendapatan (Terfilter)';
                subtitleEl.textContent = 'Klik untuk lihat total keseluruhan';
                amountContainer.dataset.amount = formatter.format(filteredProfit);
                amountValue.textContent = formatter.format(filteredProfit);
            } else {
                titleEl.textContent = 'Total Pendapatan (Keseluruhan)';
                subtitleEl.textContent = 'Klik untuk lihat total terfilter';
                amountContainer.dataset.amount = formatter.format(overallProfit);
                amountValue.textContent = formatter.format(overallProfit);
            }
        });
    }
    
    document.querySelectorAll('.toggle-amount-visibility').forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.stopPropagation();
            e.preventDefault();
            const amountContainer = this.closest('.amount-container');
            const amountValue = amountContainer.querySelector('.amount-value');
            
            if (amountValue.classList.contains('amount-hidden')) {
                amountValue.classList.remove('amount-hidden');
                this.classList.remove('bx-hide');
                this.classList.add('bx-show-alt');
            } else {
                amountValue.classList.add('amount-hidden');
                this.classList.remove('bx-show-alt');
                this.classList.add('bx-hide');
            }
        });
    });
});
</script>
@endsection

@section('script-bottom')
{{-- 3. REPLACED dpAmountModal WITH paymentActionModal --}}
<div class="modal fade" id="paymentActionModal" tabindex="-1" aria-labelledby="paymentActionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="paymentActionForm" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="field" value="status">
                <input type="hidden" name="value" id="payment_status_input" value="">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentActionModalLabel">Konfirmasi Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    {{-- Only shown for DP --}}
                    <div class="mb-3" id="dp_amount_container">
                        <label for="dp_amount_modal" class="form-label">Jumlah DP (Rp)</label>
                        <input type="text" inputmode="numeric" data-rupiah class="form-control" id="dp_amount_modal" name="dp_amount">
                    </div>
                    
                    {{-- Shown for both DP and Lunas --}}
                    <div class="mb-3">
                        <label for="payment_type_modal" class="form-label">Tipe Pembayaran</label>
                        <select class="form-select" id="payment_type_modal" name="payment_type" required>
                            @foreach ($paymentTypes as $val => $label)
                                @if($val !== 'none') 
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-0">
                        <label for="paid_at_modal" class="form-label">Tanggal Bayar</label>
                        <input type="datetime-local" class="form-control js-paid-at" id="paid_at_modal" name="paid_at" required>
                        <small class="text-muted">Default sekarang. Tidak boleh di masa depan; lebih dari 7 hari lalu hanya admin.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- URL Input Modal (NO REQUIRED) --}}
<div class="modal fade" id="urlModal" tabindex="-1" aria-labelledby="urlModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="urlForm" method="POST">
                @csrf
                @method('PUT')
                {{-- Field name will be dynamic --}}
                <input type="hidden" id="url_field_input" name="field" value="">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="urlModalLabel">Update Link</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="url_input" class="form-label">URL / Link</label>
                        {{-- REMOVED REQUIRED ATTRIBUTE --}}
                        <input type="url" class="form-control" id="url_input" name="value" placeholder="https://...">
                        <small class="text-muted">Pastikan link diawali dengan https://</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Link</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Selection Input Modal (UPDATED: Single Textarea) --}}
<div class="modal fade" id="inputSelectionModal" tabindex="-1" aria-labelledby="inputSelectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="selectionForm" method="POST">
                @csrf
                @method('PUT')
                
                <div class="modal-header">
                    <h5 class="modal-title" id="inputSelectionModalLabel">Input Pilihan Foto Pelanggan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="mdi mdi-information me-1"></i> Salin dan tempel (Paste) seluruh pesan balasan dari WhatsApp pelanggan ke kolom di bawah ini. Sistem akan otomatis memisahkan daftar foto edit dan cetak.
                    </div>
                    
                    <div class="mb-3">
                        <label for="selection_text_input" class="form-label fw-bold">Pesan Balasan WhatsApp</label>
                        <textarea class="form-control" id="selection_text_input" name="selection_text" rows="15" placeholder="Contoh:
*DAFTAR FOTO EDIT (Max 10 Foto)*
1. 1234
2. 5678

*DAFTAR FOTO CETAK*
- 10R : 1234"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Pilihan</button>
                </div>
            </form>
        </div>
    </div>
</div>
{{-- RINCIAN PENDAPATAN HARI INI (dari tabel pembayaran, paid_at hari ini) --}}
<div class="modal fade" id="todayPaymentsModal" tabindex="-1" aria-labelledby="todayPaymentsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="todayPaymentsModalLabel">
                    Pendapatan Hari Ini <small class="text-muted">· {{ now()->translatedFormat('d M Y') }}</small>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @php $jenisBadge = ['dp' => 'bg-info', 'pelunasan' => 'bg-primary', 'penuh' => 'bg-success']; @endphp
                @if ($todayPaymentsList->isEmpty())
                    <p class="text-muted text-center my-4">Belum ada pembayaran dengan tanggal bayar hari ini.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-nowrap align-middle mb-2">
                            <thead class="table-light">
                                <tr><th>Jam</th><th>Pelanggan</th><th>Invoice</th><th>Jenis</th><th>Metode</th><th class="text-end">Nominal</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($todayPaymentsList as $p)
                                    <tr>
                                        <td>{{ $p->paid_at->format('H:i') }}</td>
                                        <td>{{ $p->transaksi->customer_name ?? '-' }}</td>
                                        <td class="font-size-12">{{ $p->transaksi->receipt_code ?? '-' }}</td>
                                        <td><span class="badge {{ $jenisBadge[$p->jenis] ?? 'bg-secondary' }}">{{ ucfirst($p->jenis) }}</span></td>
                                        <td>{{ \App\Models\Pembayaran::metodeLabel($p->metode) }}</td>
                                        <td class="text-end">
                                            Rp {{ number_format($p->amount, 0, ',', '.') }}
                                            @if ($p->diinput_telat)
                                                <span class="badge bg-warning-subtle text-warning-emphasis ms-1" title="Dicatat {{ $p->created_at->format('d M Y H:i') }}">diinput telat</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold"><td colspan="5">Total ({{ $todayPaymentsList->count() }} pembayaran)</td><td class="text-end">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                @endif

                @if ($todayLateInputs->isNotEmpty())
                    <h6 class="mt-3 mb-1">Diinput hari ini untuk tanggal lain <span class="badge bg-warning-subtle text-warning-emphasis">diinput telat</span></h6>
                    <p class="text-muted font-size-12 mb-2">Tidak dihitung di total hari ini; masuk ke pendapatan pada tanggal bayarnya.</p>
                    <div class="table-responsive">
                        <table class="table table-sm table-nowrap align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Tanggal Bayar</th><th>Pelanggan</th><th>Invoice</th><th>Jenis</th><th>Metode</th><th class="text-end">Nominal</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($todayLateInputs as $p)
                                    <tr>
                                        <td>{{ $p->paid_at->format('d M Y, H:i') }}</td>
                                        <td>{{ $p->transaksi->customer_name ?? '-' }}</td>
                                        <td class="font-size-12">{{ $p->transaksi->receipt_code ?? '-' }}</td>
                                        <td><span class="badge {{ $jenisBadge[$p->jenis] ?? 'bg-secondary' }}">{{ ucfirst($p->jenis) }}</span></td>
                                        <td>{{ \App\Models\Pembayaran::metodeLabel($p->metode) }}</td>
                                        <td class="text-end">Rp {{ number_format($p->amount, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- LUNASI BOOKING ONLINE: tautkan booking transaksi_gateway (DP/lunas via Xendit) ke transaksi kasir --}}
<div class="modal fade" id="lunasiBookingModal" tabindex="-1" aria-labelledby="lunasiBookingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="lunasiBookingModalLabel"><i class="bx bx-link me-1"></i> Lunasi Booking Online</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="lb-search-step">
                    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-2">
                        <div class="flex-grow-1" style="max-width: 420px;">
                            <label for="lb-search" class="form-label mb-1">Cari booking</label>
                            <div class="input-group">
                                <input type="text" id="lb-search" class="form-control" placeholder="Nama, nomor WA, atau Order ID" autocomplete="off">
                                <span class="input-group-text"><i class="bx bx-search-alt-2"></i></span>
                            </div>
                        </div>
                        <div style="min-width: 200px;">
                            <label for="lb-status" class="form-label mb-1">Status</label>
                            <select id="lb-status" class="form-select">
                                <option value="">Semua booking</option>
                                <option value="belum_tertaut">Belum ditautkan</option>
                                <option value="belum dibayar">Belum Dibayar</option>
                                <option value="dp">DP</option>
                                <option value="sudah dibayar">Lunas</option>
                                <option value="gagal">Gagal / Expired</option>
                                <option value="perlu_review">Perlu Review</option>
                                <option value="tertaut">Sudah ditautkan</option>
                            </select>
                        </div>
                        <small class="text-muted ms-auto">Semua booking dari Payment Gateway, terbaru di atas.</small>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover table-nowrap align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Pelanggan</th>
                                    <th>Order ID</th>
                                    <th>Produk</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end">Dibayar Online</th>
                                    <th class="text-end">Sisa</th>
                                    <th>Jadwal Sesi</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="lb-results"></tbody>
                        </table>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                        <small class="text-muted" id="lb-info"></small>
                        <nav><ul class="pagination pagination-sm mb-0" id="lb-pagination"></ul></nav>
                    </div>
                </div>

                <div id="lb-pay-step" class="d-none">
                    <button type="button" class="btn btn-link px-0 mb-2" id="lb-back"><i class="bx bx-arrow-back me-1"></i> Kembali ke daftar booking</button>
                    <div class="card border mb-3">
                        <div class="card-body py-2" id="lb-selected"></div>
                    </div>
                    <div id="lb-status-warning" class="alert alert-warning d-none"></div>
                    <div class="mb-3" id="lb-dp-paid-at-group">
                        <label for="lb-dp-paid-at" class="form-label" id="lb-dp-paid-at-label">Tanggal DP Online</label>
                        <input type="datetime-local" id="lb-dp-paid-at" class="form-control">
                        <small class="text-muted" id="lb-dp-paid-at-hint"></small>
                    </div>
                    <div id="lb-pelunasan-fields">
                        <div class="mb-3">
                            <label for="lb-pelunasan" class="form-label" id="lb-pelunasan-label">Nominal Pelunasan (Rp)</label>
                            <input type="number" id="lb-pelunasan" class="form-control" min="0" readonly>
                            <small class="text-muted" id="lb-pelunasan-hint">Harus sama dengan sisa tagihan.</small>
                        </div>
                        <div class="mb-3">
                            <label for="lb-payment-type" class="form-label" id="lb-payment-type-label">Metode Pembayaran Pelunasan</label>
                            <select id="lb-payment-type" class="form-select">
                                @foreach (\App\Models\Pembayaran::PAYMENT_TYPES as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="lb-paid-at" class="form-label" id="lb-paid-at-label">Tanggal Bayar Pelunasan</label>
                            <input type="datetime-local" id="lb-paid-at" class="form-control">
                            <small class="text-muted">Default sekarang. Tidak boleh sebelum tanggal DP; lebih dari 7 hari lalu hanya admin.</small>
                        </div>
                    </div>
                    <div id="lb-full-info" class="alert alert-info d-none mb-0">Booking ini sudah lunas penuh via pembayaran online. Transaksi kasir akan dibuat tanpa pelunasan tambahan.</div>
                    <div id="lb-error" class="alert alert-danger d-none mt-3 mb-0"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary d-none" id="lb-submit"><i class="bx bx-check me-1"></i> Simpan &amp; Buat Transaksi</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    // URL relatif: selalu ke host yang sama dengan halaman (tidak bergantung APP_URL).
    const searchUrl = @json(route('transaksi.gateway.search', [], false));
    const linkUrl = @json(route('transaksi.gateway.link', [], false));
    // Layout master tidak punya <meta name="csrf-token">, jadi token diambil langsung dari server.
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
    const $ = (id) => document.getElementById(id);
    const rp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let timer = null, results = [], selected = null, busy = false;
    let currentPage = 1, lastPage = 1, requestSeq = 0;

    function reset() {
        selected = null;
        $('lb-search-step').classList.remove('d-none');
        $('lb-pay-step').classList.add('d-none');
        $('lb-submit').classList.add('d-none');
        $('lb-error').classList.add('d-none');
    }

    const STATUS_BADGES = {
        'belum dibayar': ['bg-warning', 'Belum Dibayar'],
        'menunggu pembayaran': ['bg-warning', 'Menunggu Bayar'],
        'dp': ['bg-info', 'DP'],
        'sudah dibayar': ['bg-success', 'Lunas'],
        'gagal': ['bg-danger', 'Gagal'],
        'perlu_review': ['bg-dark', 'Perlu Review'],
    };
    const statusBadge = (s) => {
        const [cls, label] = STATUS_BADGES[s] || ['bg-secondary', s || '-'];
        return `<span class="badge ${cls}">${esc(label)}</span>`;
    };

    function render(meta) {
        const box = $('lb-results');
        if (!results.length) {
            box.innerHTML = `<tr><td colspan="9" class="text-center text-muted py-4">${
                ($('lb-search').value.trim() || $('lb-status').value) ? 'Tidak ada booking yang cocok.' : 'Belum ada booking di Payment Gateway.'
            }</td></tr>`;
        } else {
            box.innerHTML = results.map((r, i) => `
                <tr>
                    <td>
                        <div class="fw-semibold">${esc(r.customer_name)}</div>
                        <div class="font-size-12 text-muted"><i class="bx bx-phone"></i> ${esc(r.phone_number || '-')}</div>
                    </td>
                    <td>
                        <div class="font-size-12">${esc(r.order_id || '-')}</div>
                        <div class="font-size-12 text-muted">${esc(r.created_at || '')}</div>
                    </td>
                    <td>
                        <div class="fw-semibold">${esc(r.product)}</div>
                        <div class="font-size-12 text-muted">${esc(r.packet_name)}</div>
                    </td>
                    <td class="text-end fw-semibold">${rp(r.total_price)}</td>
                    <td class="text-end">
                        ${r.has_online_paid ? rp(r.paid_amount) : '<span class="text-muted">–</span>'}
                        <div class="font-size-12 text-muted">${esc(r.paid_at || '')}</div>
                    </td>
                    <td class="text-end ${r.remaining > 0 ? 'text-danger fw-semibold' : 'text-success'}">${r.remaining > 0 ? rp(r.remaining) : 'Lunas'}</td>
                    <td>${esc(r.session_date || '-')}<div class="font-size-12 text-muted">${esc(r.session_time || '')}</div></td>
                    <td>${statusBadge(r.status)}</td>
                    <td class="text-center">${
                        r.linked_receipt
                            ? `<span class="badge bg-light text-dark" title="Sudah ditautkan ke transaksi kasir">Sudah ditautkan</span><div class="font-size-12 text-muted">${esc(r.linked_receipt)}</div>`
                            : r.payable
                                ? `<button type="button" class="btn btn-primary btn-sm" data-idx="${i}">${r.remaining > 0 ? 'Lunasi' : 'Tautkan'}</button>`
                                : `<span class="badge bg-warning-subtle text-warning-emphasis" title="Selesaikan dulu di menu Payment Gateway">Perlu review</span>`
                    }</td>
                </tr>`).join('');
        }

        currentPage = meta?.current_page || 1;
        lastPage = meta?.last_page || 1;
        $('lb-info').textContent = meta && meta.total
            ? `Menampilkan ${meta.from}–${meta.to} dari ${meta.total} booking` : '';

        // Pagination: Prev, beberapa nomor halaman di sekitar halaman aktif, Next
        const pages = [];
        const from = Math.max(1, currentPage - 2), to = Math.min(lastPage, currentPage + 2);
        const item = (label, page, { active = false, disabled = false } = {}) =>
            `<li class="page-item ${active ? 'active' : ''} ${disabled ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="${page}">${label}</a></li>`;
        pages.push(item('&laquo;', currentPage - 1, { disabled: currentPage <= 1 }));
        if (from > 1) pages.push(item('1', 1), from > 2 ? item('…', from, { disabled: true }) : '');
        for (let p = from; p <= to; p++) pages.push(item(p, p, { active: p === currentPage }));
        if (to < lastPage) pages.push(to < lastPage - 1 ? item('…', to, { disabled: true }) : '', item(lastPage, lastPage));
        pages.push(item('&raquo;', currentPage + 1, { disabled: currentPage >= lastPage }));
        $('lb-pagination').innerHTML = lastPage > 1 ? pages.join('') : '';
    }

    function load(page = 1) {
        const seq = ++requestSeq;
        const q = $('lb-search').value.trim();
        $('lb-results').innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4"><i class="bx bx-loader bx-spin"></i> Memuat...</td></tr>';
        fetch(searchUrl + '?q=' + encodeURIComponent(q) + '&status=' + encodeURIComponent($('lb-status').value) + '&page=' + page, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then((r) => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then((j) => {
                if (seq !== requestSeq) return; // abaikan respons lama (ketikan cepat)
                results = j.data || [];
                render(j.meta);
            })
            .catch((err) => {
                if (seq !== requestSeq) return;
                console.error('Lunasi Booking Online: gagal memuat daftar booking', err);
                $('lb-results').innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">Gagal memuat data (${esc(err.message || 'error')}).
                    <a href="#" class="ms-1" id="lb-retry">Coba lagi</a></td></tr>`;
            });
    }

    function choose(r) {
        selected = r;
        $('lb-search-step').classList.add('d-none');
        $('lb-pay-step').classList.remove('d-none');
        $('lb-submit').classList.remove('d-none');
        $('lb-error').classList.add('d-none');
        $('lb-selected').innerHTML = `
            <div class="fw-bold">${esc(r.customer_name)} <span class="text-muted fw-normal">· ${esc(r.phone_number)}</span></div>
            <div class="font-size-12 text-muted">${esc(r.order_id)} · ${esc(r.packet)} · Sesi ${esc(r.session_date || '-')} ${esc(r.session_time || '')}</div>
            <div class="mt-1">Status ${statusBadge(r.status)} · Total ${rp(r.total_price)}
                ${r.has_online_paid ? `· ${r.status === 'dp' ? 'DP' : 'Dibayar'} online ${rp(r.paid_amount)} <small class="text-muted">(${esc(r.paid_at)})</small>` : '· Belum ada pembayaran online'}
                · Sisa <strong>${rp(r.remaining)}</strong></div>`;

        const needsPayment = r.remaining > 0;
        const fullAtCashier = !r.has_online_paid; // belum dibayar / gagal / bayar di lokasi
        $('lb-pelunasan-fields').classList.toggle('d-none', !needsPayment);
        $('lb-full-info').classList.toggle('d-none', needsPayment);
        $('lb-pelunasan').value = needsPayment ? r.remaining : '';

        $('lb-pelunasan-label').textContent = fullAtCashier ? 'Nominal Pembayaran (Rp)' : 'Nominal Pelunasan (Rp)';
        $('lb-pelunasan-hint').textContent = fullAtCashier ? 'Dibayar penuh di kasir, harus sama dengan total tagihan.' : 'Harus sama dengan sisa tagihan.';
        $('lb-payment-type-label').textContent = fullAtCashier ? 'Metode Pembayaran' : 'Metode Pembayaran Pelunasan';
        $('lb-paid-at-label').textContent = fullAtCashier ? 'Tanggal Bayar' : 'Tanggal Bayar Pelunasan';

        // Tanggal bayar online hanya relevan jika memang ada pembayaran online.
        $('lb-dp-paid-at-group').classList.toggle('d-none', fullAtCashier);
        $('lb-dp-paid-at-label').textContent = needsPayment ? 'Tanggal DP Online' : 'Tanggal Bayar Online';
        $('lb-dp-paid-at').value = fullAtCashier ? '' : (r.paid_at_value || '');
        $('lb-dp-paid-at').max = window.yunasNowLocal();
        $('lb-dp-paid-at-hint').textContent = 'Default dari booking online (' + (r.paid_at_source || '-') + '). Ubah hanya jika memang berbeda.';
        window.yunasResetPaidAt($('lb-paid-at'));
        $('lb-paid-at').min = fullAtCashier ? '' : (r.paid_at_value || '');

        const warn = $('lb-status-warning');
        if (r.status === 'gagal') {
            warn.textContent = 'Booking ini berstatus Gagal/Expired. Pastikan jadwal sesi masih tersedia dan tidak bentrok sebelum melunasi.';
            warn.classList.remove('d-none');
        } else if (fullAtCashier && r.status !== 'belum dibayar' && r.status !== 'menunggu pembayaran') {
            warn.textContent = 'Status booking: ' + r.status + '. Pastikan data sudah benar sebelum melunasi.';
            warn.classList.remove('d-none');
        } else {
            warn.classList.add('d-none');
        }
    }

    $('lb-search').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(1), 350); });
    $('lb-status').addEventListener('change', () => load(1));
    $('lb-pagination').addEventListener('click', (e) => {
        const a = e.target.closest('[data-page]');
        if (!a) return;
        e.preventDefault();
        const page = Number(a.dataset.page);
        if (a.parentElement.classList.contains('disabled') || page < 1 || page > lastPage || page === currentPage) return;
        load(page);
    });
    $('lb-results').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-idx]');
        if (btn) choose(results[Number(btn.dataset.idx)]);
    });
    $('lb-back').addEventListener('click', reset);
    $('lunasiBookingModal').addEventListener('hidden.bs.modal', reset);
    // Muat daftar saat modal mulai dibuka (show) — dan juga langsung saat tombol diklik,
    // sehingga tidak bergantung pada satu event Bootstrap saja. requestSeq mencegah render ganda.
    let lastOpenLoad = 0;
    const openLoad = () => {
        if (Date.now() - lastOpenLoad < 500) return;
        lastOpenLoad = Date.now();
        reset();
        load(1);
    };
    $('lunasiBookingModal').addEventListener('show.bs.modal', openLoad);
    document.querySelectorAll('[data-bs-target="#lunasiBookingModal"]').forEach((btn) => btn.addEventListener('click', openLoad));
    $('lunasiBookingModal').addEventListener('shown.bs.modal', () => $('lb-search').focus());
    $('lb-results').addEventListener('click', (e) => {
        if (e.target.id === 'lb-retry') { e.preventDefault(); load(currentPage); }
    });

    $('lb-submit').addEventListener('click', () => {
        if (!selected || busy) return;
        const needsPayment = selected.remaining > 0;
        const kind = selected.has_online_paid ? 'pelunasan' : 'pembayaran penuh';
        if (needsPayment && !confirm('Terima ' + kind + ' ' + rp(selected.remaining) + ' (' + $('lb-payment-type').value + ') untuk ' + selected.customer_name + '?')) return;

        busy = true;
        $('lb-submit').disabled = true;
        $('lb-error').classList.add('d-none');

        const body = new FormData();
        body.append('gateway_id', selected.id);
        if ($('lb-dp-paid-at').value) body.append('dp_paid_at', $('lb-dp-paid-at').value);
        if (needsPayment) {
            body.append('pelunasan', $('lb-pelunasan').value);
            body.append('payment_type', $('lb-payment-type').value);
            body.append('paid_at', $('lb-paid-at').value);
        }

        fetch(linkUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body })
            .then(async (r) => ({ ok: r.ok, j: await r.json().catch(() => ({})) }))
            .then(({ ok, j }) => {
                if (!ok) {
                    const msg = j.message || (j.errors ? Object.values(j.errors).flat()[0] : 'Gagal menyimpan.');
                    throw new Error(msg);
                }
                alert(j.message);
                window.location.reload();
            })
            .catch((err) => {
                $('lb-error').textContent = err.message;
                $('lb-error').classList.remove('d-none');
            })
            .finally(() => { busy = false; $('lb-submit').disabled = false; });
    });
})();
</script>
@endsection