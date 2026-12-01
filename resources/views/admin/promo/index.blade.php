@extends('layouts.master')

@section('title')
    Bagikan Promo
@endsection

@section('css')
<style>
    .wa-preview-box {
        background-color: #e7f8ee;
        border: 1px solid #b7e4c7;
        border-radius: 0.5rem;
        padding: 0.85rem 1rem;
        white-space: pre-wrap;
        word-break: break-word;
        font-size: 13px;
        color: #1b4332;
        min-height: 76px;
    }
    .promo-item-card {
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 0.5rem;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .promo-item-card.is-editing {
        border-color: #5b73e8;
        background-color: rgba(91, 115, 232, 0.06);
    }
    .promo-item-card.is-disabled {
        opacity: 0.65;
        background-color: #f8f9fa;
    }
    .color-swatch-btn {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 2px solid transparent;
        padding: 0;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.12);
    }
    .color-swatch-btn:hover {
        transform: scale(1.1);
    }
    .color-swatch-btn.is-active {
        box-shadow: 0 0 0 2px #fff, 0 0 0 4px #2b2e3b;
        transform: scale(1.08);
    }
    .promo-color-picker {
        width: 34px;
        height: 28px;
        padding: 2px;
        cursor: pointer;
    }
    .btn.wa-promo-btn {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        height: 30px;
        padding: 0 0.5rem;
        max-width: 115px;
        --bs-btn-bg: var(--wa-btn-color, #34c38f);
        --bs-btn-border-color: var(--wa-btn-color, #34c38f);
        --bs-btn-color: #fff;
        --bs-btn-hover-bg: var(--wa-btn-color, #34c38f);
        --bs-btn-hover-border-color: var(--wa-btn-color, #34c38f);
        --bs-btn-hover-color: #fff;
        --bs-btn-active-bg: var(--wa-btn-color, #34c38f);
        --bs-btn-active-border-color: var(--wa-btn-color, #34c38f);
        --bs-btn-active-color: #fff;
        background-color: var(--wa-btn-color, #34c38f);
        border-color: var(--wa-btn-color, #34c38f);
        color: #fff;
        transition: filter 0.15s ease, background-color 0.15s ease, color 0.15s ease;
    }
    .btn.wa-promo-btn .wa-promo-label {
        display: inline-block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 11.5px;
        font-weight: 500;
        line-height: 1.2;
    }
    .btn.wa-promo-btn:hover,
    .btn.wa-promo-btn:focus {
        background-color: var(--wa-btn-color, #34c38f);
        border-color: var(--wa-btn-color, #34c38f);
        color: #fff;
        filter: brightness(0.92);
    }
    .btn.wa-promo-btn.is-sent {
        --bs-btn-bg: transparent;
        --bs-btn-border-color: var(--wa-btn-color, #34c38f);
        --bs-btn-color: var(--wa-btn-color, #34c38f);
        --bs-btn-hover-bg: var(--wa-btn-color, #34c38f);
        --bs-btn-hover-border-color: var(--wa-btn-color, #34c38f);
        --bs-btn-hover-color: #fff;
        background-color: transparent;
        border-color: var(--wa-btn-color, #34c38f);
        color: var(--wa-btn-color, #34c38f);
    }
    .btn.wa-promo-btn.is-sent:hover,
    .btn.wa-promo-btn.is-sent:focus {
        background-color: var(--wa-btn-color, #34c38f);
        border-color: var(--wa-btn-color, #34c38f);
        color: #fff;
        filter: none;
    }
    .btn.wa-promo-btn .wa-sent-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        width: 15px;
        height: 15px;
        border-radius: 50%;
        background-color: #34c38f;
        color: #fff;
        font-size: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid #fff;
        line-height: 1;
    }
    .broadcast-recipient-item {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.55rem 0.75rem;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 0.45rem;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
        user-select: none;
    }
    .broadcast-recipient-item:hover {
        background-color: #f8f9fa;
    }
    .broadcast-recipient-item.is-selected {
        border-color: #34c38f;
        background-color: rgba(52, 195, 143, 0.07);
    }
    .broadcast-queue-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.45rem 0.7rem;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 0.4rem;
        font-size: 12.5px;
        cursor: pointer;
    }
    .broadcast-queue-item.is-current {
        border-color: #5b73e8;
        background-color: rgba(91, 115, 232, 0.08);
    }
    .broadcast-queue-item.is-done {
        background-color: rgba(52, 195, 143, 0.07);
        border-color: rgba(52, 195, 143, 0.35);
    }
</style>
@endsection

@section('content')
    @component('common-components.breadcrumb')
        @slot('pagetitle') Management Data @endslot
        @slot('title') Bagikan Promo @endslot
    @endcomponent

    <div class="row">
        <div class="col-12">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="mdi mdi-check-all me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="mdi mdi-block-helper me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="mdi mdi-block-helper me-2"></i>{{ $errors->first() }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        </div>
    </div>

    @php
        $sampleTransaksi = $transactions->first();
        $sampleCustomerName = $sampleTransaksi?->customer_name ?? 'Budi';
        $sampleProductName = $sampleTransaksi?->packet?->product?->name ?? 'Studio Foto';
        $samplePacketName = $sampleTransaksi?->packet?->name ?? 'Paket Wisuda';
        $sampleDate = $sampleTransaksi?->created_at ? $sampleTransaksi->created_at->format('d M Y') : now()->format('d M Y');
        $sampleNota = $sampleTransaksi?->receipt_code ?? 'INV/20261127/001';
    @endphp

    {{-- BAGIAN ATAS: FORM TAMBAH/EDIT PROMO & DAFTAR SEMUA PROMO TERSIMPAN --}}
    <div class="row">
        {{-- FORM NAMA PROMO & ISI PROMO (DEFAULT: TAMBAH PROMO BARU) --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h4 class="card-title mb-0">
                            <i class="uil-megaphone text-primary me-1"></i>
                            <span id="promoFormHeading">Tambah Promo Baru</span>
                        </h4>
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="btnCancelEdit" onclick="resetPromoForm()">
                            <i class="uil-times me-1"></i>Batal Edit
                        </button>
                    </div>

                    @php
                        $selectedPromoColor = \App\Models\Promo::normalizeColor(old('color', \App\Models\Promo::DEFAULT_COLOR));
                    @endphp

                    <form method="POST"
                          id="promoForm"
                          action="{{ route('promos.store') }}"
                          data-store-url="{{ route('promos.store') }}"
                          data-update-url-template="{{ route('promos.update', ['promo' => '__ID__']) }}">
                        @csrf
                        <input type="hidden" name="_method" id="promoFormMethod" value="POST">

                        <div class="mb-3">
                            <label for="promoNameInput" class="form-label fw-semibold">Nama Promo <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="promoNameInput"
                                   name="name"
                                   class="form-control"
                                   maxlength="255"
                                   placeholder="Contoh: Promo Lebaran / Diskon Wisuda 20%"
                                   value="{{ old('name') }}"
                                   required>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <label for="promoContentInput" class="form-label fw-semibold mb-0">Isi Promo <span class="text-danger">*</span></label>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-soft-primary" id="aiPromoGenerateBtn" onclick="generateAiPromo()">
                                        <i class="uil-robot me-1"></i>Buat dengan AI
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="openGeminiKeyModal()" title="Set API Key Gemini">
                                        <i class="uil-key-skeleton"></i>
                                    </button>
                                </div>
                            </div>
                            <textarea id="promoContentInput"
                                      name="content"
                                      class="form-control"
                                      rows="4"
                                      maxlength="5000"
                                      placeholder="Tulis isi pesan promo yang akan langsung dikirim ke WhatsApp pelanggan..."
                                      required>{{ old('content') }}</textarea>
                            <small class="text-muted d-none" id="aiPromoNote"></small>
                        </div>

                        <div class="mb-3">
                            <label for="promoColorInput" class="form-label fw-semibold">Warna Ikon WhatsApp</label>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span id="promoColorPreviewBtn"
                                      class="btn btn-sm wa-promo-btn flex-shrink-0"
                                      style="--wa-btn-color: {{ $selectedPromoColor }}; pointer-events: none;"
                                      title="Preview Tombol WhatsApp">
                                    <i class="uil uil-whatsapp font-size-16 flex-shrink-0"></i>
                                    <span class="wa-promo-label" id="promoColorPreviewLabel">{{ old('name') ?: 'Preview Promo' }}</span>
                                </span>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    @foreach(\App\Models\Promo::PRESET_COLORS as $hex => $label)
                                        <button type="button"
                                                class="color-swatch-btn js-color-swatch {{ strtolower($selectedPromoColor) === strtolower($hex) ? 'is-active' : '' }}"
                                                style="background-color: {{ $hex }};"
                                                data-color="{{ $hex }}"
                                                title="{{ $label }}"
                                                aria-label="Pilih warna {{ $label }}"
                                                onclick="setPromoColor('{{ $hex }}')"></button>
                                    @endforeach
                                </div>
                                <div class="d-flex align-items-center gap-1 ms-1">
                                    <input type="color"
                                           id="promoColorInput"
                                           name="color"
                                           class="form-control form-control-color promo-color-picker"
                                           value="{{ $selectedPromoColor }}"
                                           title="Pilih warna kustom"
                                           oninput="setPromoColor(this.value)">
                                    <span id="promoColorHexLabel" class="text-muted font-size-12 text-uppercase">{{ $selectedPromoColor }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- PREVIEW PESAN WHATSAPP --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold font-size-13 text-success mb-1">
                                <i class="uil-whatsapp me-1"></i>Preview Pesan WhatsApp
                            </label>
                            <div id="waMessagePreview" class="wa-preview-box"></div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                            <button type="submit" class="btn btn-primary waves-effect waves-light" id="promoSubmitBtn">
                                <i class="uil-plus-circle me-1"></i>Tambah Promo
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- DAFTAR SEMUA PROMO TERSIMPAN --}}
        <div class="col-lg-5 mt-3 mt-lg-0">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <h4 class="card-title mb-1">
                                Promo Tersimpan ({{ $promos->count() }})
                                <span class="badge bg-soft-primary text-primary ms-1 font-size-12">
                                    <span id="activePromoCount">{{ $activePromos->count() }}</span>/{{ \App\Models\Promo::MAX_ACTIVE_PROMOS }} Aktif
                                </span>
                            </h4>
                            <p class="card-title-desc mb-0">Maksimal {{ \App\Models\Promo::MAX_ACTIVE_PROMOS }} promo aktif yang tampil sebagai tombol WhatsApp di tabel pelanggan.</p>
                        </div>
                    </div>

                    @if($promos->isEmpty())
                        <div class="text-center text-muted my-auto py-4">
                            <i class="uil-megaphone font-size-24 d-block mb-2"></i>
                            Belum ada promo tersimpan.<br>
                            <small>Tambahkan promo pertama Anda di form samping.</small>
                        </div>
                    @else
                        <div class="d-flex flex-column gap-2" style="max-height: 400px; overflow-y: auto;">
                            @foreach($promos as $promo)
                                @php $promoColor = $promo->button_color; @endphp
                                <div class="p-3 promo-item-card {{ !$promo->is_active ? 'is-disabled' : '' }}" data-promo-card-id="{{ $promo->id }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="flex-grow-1" style="min-width: 0;">
                                            <div class="fw-semibold text-truncate d-flex align-items-center gap-2" title="{{ $promo->name }}">
                                                <span class="d-inline-flex align-items-center justify-content-center rounded flex-shrink-0"
                                                      style="width: 22px; height: 22px; background-color: {{ $promoColor }}; color: #fff;">
                                                    <i class="uil uil-whatsapp font-size-13"></i>
                                                </span>
                                                <span class="text-truncate">{{ $promo->name }}</span>
                                                <span class="badge bg-soft-secondary text-secondary font-size-11 flex-shrink-0 js-promo-disabled-badge {{ $promo->is_active ? 'd-none' : '' }}">Nonaktif</span>
                                            </div>
                                            <div class="text-muted font-size-12 mt-1" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                                {{ $promo->content }}
                                            </div>
                                            <div class="text-muted font-size-11 mt-1">
                                                <span class="js-promo-share-count" data-promo-id="{{ $promo->id }}">{{ $promo->shares_count }}</span>x dibagikan
                                                &middot; {{ $promo->updated_at->format('d M Y H:i') }}
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <div class="form-check form-switch mb-0 me-1 d-inline-flex align-items-center"
                                                 title="{{ $promo->is_active ? 'Nonaktifkan Promo' : 'Aktifkan Promo' }}">
                                                <input class="form-check-input js-promo-toggle-switch"
                                                       type="checkbox"
                                                       role="switch"
                                                       style="cursor: pointer;"
                                                       data-promo-id="{{ $promo->id }}"
                                                       data-promo-name="{{ $promo->name }}"
                                                       data-toggle-url="{{ route('promos.toggle', $promo->id) }}"
                                                       {{ $promo->is_active ? 'checked' : '' }}
                                                       onchange="togglePromoStatus(this)"
                                                       aria-label="{{ $promo->is_active ? 'Nonaktifkan promo ' . $promo->name : 'Aktifkan promo ' . $promo->name }}">
                                            </div>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-success py-0 px-2"
                                                    onclick="openBroadcastModal({{ $promo->id }})"
                                                    title="Kirim Promo ke Banyak Nomor">
                                                <i class="uil-message"></i>
                                            </button>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2"
                                                    onclick="editPromo({{ $promo->id }})"
                                                    title="Edit Promo">
                                                <i class="uil-edit"></i>
                                            </button>
                                            <form method="POST"
                                                  action="{{ route('promos.destroy', $promo->id) }}"
                                                  onsubmit="return confirm('Hapus promo &quot;{{ addslashes($promo->name) }}&quot;?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus Promo">
                                                    <i class="uil-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- BAGIAN BAWAH: DATA TRANSAKSI PELANGGAN & TOMBOL SHARE WHATSAPP PER PROMO --}}
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h4 class="card-title mb-0">Data Pelanggan dari Transaksi (Termasuk Transaksi Sebelumnya)</h4>
                        <div class="d-flex flex-wrap gap-1">
                            @php
                                $baseFilterParams = request()->except(['start_date', 'end_date', 'page']);
                                $isAllTime = !request()->filled('start_date') && !request()->filled('end_date');
                            @endphp
                            <a href="{{ route('promos.index', $baseFilterParams) }}"
                               class="btn btn-sm {{ $isAllTime ? 'btn-primary' : 'btn-outline-secondary' }}">
                                Semua Waktu
                            </a>
                            <a href="{{ route('promos.index', array_merge($baseFilterParams, ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->endOfMonth()->toDateString()])) }}"
                               class="btn btn-sm btn-outline-secondary">
                                Bulan Ini
                            </a>
                            <a href="{{ route('promos.index', array_merge($baseFilterParams, ['start_date' => now()->subMonths(3)->toDateString(), 'end_date' => now()->toDateString()])) }}"
                               class="btn btn-sm btn-outline-secondary">
                                3 Bulan Terakhir
                            </a>
                        </div>
                    </div>

                    {{-- FILTER DATA TRANSAKSI --}}
                    <form method="GET" action="{{ route('promos.index') }}" class="bg-light rounded p-3 mb-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label font-size-12 fw-semibold mb-1">Cari Nama / Nomor HP</label>
                                <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Nama atau no. HP">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label font-size-12 fw-semibold mb-1">Dari Tanggal</label>
                                <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label font-size-12 fw-semibold mb-1">Sampai Tanggal</label>
                                <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2 d-flex gap-1">
                                <button type="submit" class="btn btn-sm btn-primary w-100">
                                    <i class="uil-filter me-1"></i>Filter
                                </button>
                                <a href="{{ route('promos.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                                    <i class="uil-redo"></i>
                                </a>
                            </div>
                        </div>
                    </form>

                    {{-- TABEL DATA TRANSAKSI + MULTI LOGO WHATSAPP PER PROMO --}}
                    <div class="table-responsive">
                        <table class="table table-hover table-centered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th>Pelanggan</th>
                                    <th>Tanggal Transaksi</th>
                                    <th class="text-center" style="min-width: 220px;">Bagikan WhatsApp</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($transactions as $trx)
                                    @php
                                        $normalizedPhone = \App\Models\Promo::normalizePhone($trx->phone_number);
                                        $trxSharedPromos = $sharedMap[$trx->transaction_id] ?? [];
                                    @endphp
                                    <tr>
                                        <td>{{ $transactions->firstItem() + $loop->index }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $trx->customer_name }}</div>
                                            <div class="text-muted font-size-12">
                                                <i class="bx bx-phone me-1"></i>{{ $trx->phone_number ?: '-' }}
                                            </div>
                                        </td>
                                        <td class="text-nowrap font-size-13">
                                            {{ $trx->created_at ? $trx->created_at->format('d M Y, H:i') : '-' }}
                                        </td>
                                        <td class="text-center">
                                            @if(!$normalizedPhone)
                                                <span class="badge bg-soft-secondary text-muted">No. HP kosong</span>
                                            @elseif($promos->isEmpty())
                                                <span class="text-muted font-size-12">
                                                    <i class="uil-info-circle me-1"></i>Tambahkan promo di atas terlebih dahulu
                                                </span>
                                            @else
                                                <div class="d-flex flex-wrap align-items-center justify-content-center gap-1">
                                                    @foreach($promos as $promo)
                                                        @php
                                                            $waUrl = \App\Models\Promo::buildWhatsappUrl($promo->name, $promo->content, $trx);
                                                            $sentAt = $trxSharedPromos[$promo->id] ?? null;
                                                            $promoColor = $promo->button_color;
                                                            $tooltipText = 'Promo: ' . $promo->name . ($sentAt ? ' (Terkirim ' . $sentAt->format('d M H:i') . ')' : '');
                                                        @endphp
                                                        <a href="{{ $waUrl }}"
                                                           target="_blank"
                                                           rel="noopener"
                                                           class="btn btn-sm wa-promo-btn js-wa-share-btn {{ $sentAt ? 'is-sent' : '' }} {{ !$promo->is_active ? 'd-none' : '' }}"
                                                           style="--wa-btn-color: {{ $promoColor }};"
                                                           data-promo-id="{{ $promo->id }}"
                                                           data-promo-name="{{ $promo->name }}"
                                                           data-transaction-id="{{ $trx->transaction_id }}"
                                                           data-bs-toggle="tooltip"
                                                           data-bs-placement="top"
                                                           title="{{ $tooltipText }}"
                                                           aria-label="{{ $tooltipText }}">
                                                            <i class="uil uil-whatsapp font-size-15 flex-shrink-0"></i>
                                                            <span class="wa-promo-label">{{ $promo->name }}</span>
                                                            @if($sentAt)
                                                                <span class="wa-sent-badge js-sent-icon"><i class="uil uil-check"></i></span>
                                                            @endif
                                                        </a>
                                                    @endforeach
                                                    <span class="text-muted font-size-12 js-all-promos-disabled-msg {{ $activePromos->isNotEmpty() ? 'd-none' : '' }}">
                                                        <i class="uil-eye-slash me-1"></i>Semua promo sedang dinonaktifkan
                                                    </span>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-5">
                                            <i class="uil-receipt font-size-24 d-block mb-2"></i>
                                            Tidak ada data transaksi yang cocok dengan filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $transactions->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL POPUP BATAS MAKSIMAL 5 PROMO AKTIF --}}
    <div class="modal fade" id="promoLimitModal" tabindex="-1" aria-labelledby="promoLimitModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <div class="avatar-sm mx-auto mb-3">
                        <span class="avatar-title rounded-circle bg-soft-warning text-warning font-size-24">
                            <i class="uil-exclamation-triangle"></i>
                        </span>
                    </div>
                    <h5 class="mb-2" id="promoLimitModalLabel">Batas Promo Aktif Tercapai</h5>
                    <p class="text-muted font-size-13 mb-4" id="promoLimitModalMessage">
                        Maksimal hanya <strong>{{ \App\Models\Promo::MAX_ACTIVE_PROMOS }} promo</strong> yang dapat diaktifkan bersamaan. Nonaktifkan salah satu promo terlebih dahulu untuk mengaktifkan promo ini.
                    </p>
                    <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal">Mengerti</button>
                </div>
            </div>
        </div>
    </div>
    {{-- MODAL POPUP KIRIM 1 PROMO KE BANYAK NOMOR --}}
    <div class="modal fade" id="broadcastPromoModal" tabindex="-1" aria-labelledby="broadcastPromoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span id="broadcastPromoBadge"
                              class="d-inline-flex align-items-center justify-content-center rounded flex-shrink-0"
                              style="width: 30px; height: 30px; background-color: #34c38f; color: #fff;">
                            <i class="uil uil-whatsapp font-size-16"></i>
                        </span>
                        <div style="min-width: 0;">
                            <h5 class="modal-title mb-0 text-truncate" id="broadcastPromoModalLabel">Kirim Promo ke Banyak Nomor</h5>
                            <div class="text-muted font-size-12 text-truncate" id="broadcastPromoSubtitle"></div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                {{-- STEP 1: PILIH NOMOR TUJUAN --}}
                <div class="modal-body" id="broadcastStepSelect">
                    <div class="row g-2 align-items-end mb-2">
                        <div class="col-md-5">
                            <label class="form-label font-size-12 fw-semibold mb-1">Cari Nama / Nomor HP</label>
                            <input type="search"
                                   id="broadcastSearchInput"
                                   class="form-control form-control-sm"
                                   placeholder="Ketik nama atau no. HP..."
                                   oninput="renderBroadcastRecipientList()">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label font-size-12 fw-semibold mb-1">Dari Tanggal</label>
                            <input type="date"
                                   id="broadcastStartDate"
                                   class="form-control form-control-sm"
                                   onchange="renderBroadcastRecipientList()">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label font-size-12 fw-semibold mb-1">Sampai Tanggal</label>
                            <input type="date"
                                   id="broadcastEndDate"
                                   class="form-control form-control-sm"
                                   onchange="renderBroadcastRecipientList()">
                        </div>
                        <div class="col-md-1 d-grid">
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary"
                                    title="Reset Filter"
                                    onclick="resetBroadcastFilters()">
                                <i class="uil-redo"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 py-1 border-bottom">
                        <div class="form-check mb-0">
                            <input class="form-check-input"
                                   type="checkbox"
                                   id="broadcastOnlyUnsentCheck"
                                   onchange="renderBroadcastRecipientList()">
                            <label class="form-check-label font-size-12" for="broadcastOnlyUnsentCheck">
                                Hanya yang belum terkirim promo ini
                            </label>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 font-size-12" onclick="selectVisibleBroadcastRecipients()">
                                Pilih Semua (Tampil)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 font-size-12" onclick="clearBroadcastSelections()">
                                Reset Pilihan
                            </button>
                        </div>
                    </div>

                    <div id="broadcastRecipientsLoading" class="text-center text-muted py-4 d-none">
                        <div class="spinner-border spinner-border-sm text-primary me-1" role="status"></div>
                        Memuat daftar nomor pelanggan...
                    </div>

                    <div id="broadcastRecipientsList" class="d-flex flex-column gap-2" style="max-height: 360px; overflow-y: auto;"></div>
                </div>

                {{-- STEP 2: ANTRIAN PENGIRIMAN CEPAT --}}
                <div class="modal-body d-none" id="broadcastStepSend">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="fw-semibold font-size-13">Progres Pengiriman</span>
                        <span class="text-muted font-size-12" id="broadcastProgressText">0 / 0 terkirim</span>
                    </div>
                    <div class="progress mb-3" style="height: 8px;">
                        <div id="broadcastProgressBar" class="progress-bar bg-success" role="progressbar" style="width: 0%;"></div>
                    </div>

                    <div id="broadcastCurrentCard" class="p-3 rounded border bg-light mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div>
                                <div class="text-muted font-size-11 text-uppercase">Tujuan Saat Ini</div>
                                <div class="fw-semibold font-size-15" id="broadcastCurrentCustomerName">-</div>
                                <div class="text-muted font-size-12" id="broadcastCurrentCustomerPhone">-</div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-success" id="btnBroadcastSendNext" onclick="sendCurrentBroadcastRecipient()">
                                    <i class="uil uil-whatsapp me-1"></i>Kirim WA &amp; Lanjut
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="btnBroadcastSkip" onclick="skipCurrentBroadcastRecipient()">
                                    Lewati
                                </button>
                            </div>
                        </div>
                        <div id="broadcastCurrentPreview" class="wa-preview-box" style="max-height: 150px; overflow-y: auto;"></div>
                    </div>

                    <div id="broadcastDoneAlert" class="alert alert-success d-none mb-3">
                        <i class="mdi mdi-check-all me-1"></i>
                        Semua nomor terpilih dalam antrian sudah selesai diproses!
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-semibold font-size-12 text-muted">Daftar Antrian Terpilih</span>
                        <button type="button"
                                class="btn btn-sm btn-outline-success py-0 px-2 font-size-12"
                                id="btnBroadcastOpenAll"
                                onclick="openAllRemainingBroadcastTabs()"
                                title="Membuka tab WhatsApp untuk seluruh nomor yang tersisa sekaligus (pastikan popup browser diizinkan)">
                            <i class="uil uil-external-link-alt me-1"></i>Buka Semua Sekaligus
                        </button>
                    </div>
                    <div id="broadcastQueueList" class="d-flex flex-column gap-1" style="max-height: 200px; overflow-y: auto;"></div>
                </div>

                <div class="modal-footer justify-content-between" id="broadcastFooterSelect">
                    <span class="text-muted font-size-12" id="broadcastSelectedCountText">0 nomor dipilih</span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-success" id="btnBroadcastStartQueue" onclick="startBroadcastQueue()" disabled>
                            <i class="uil uil-whatsapp me-1"></i>Mulai Kirim (<span id="broadcastStartCount">0</span>)
                        </button>
                    </div>
                </div>

                <div class="modal-footer justify-content-between d-none" id="broadcastFooterSend">
                    <button type="button" class="btn btn-outline-secondary" onclick="backToBroadcastSelect()">
                        <i class="uil-arrow-left me-1"></i>Kembali Pilih Nomor
                    </button>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Selesai</button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL SET API KEY GEMINI --}}
    <div class="modal fade" id="geminiKeyModal" tabindex="-1" aria-labelledby="geminiKeyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="geminiKeyModalLabel"><i class="uil-key-skeleton me-1 text-primary"></i>Pengaturan Gemini API</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted font-size-13 mb-3">
                        Dapatkan API key gratis di
                        <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener">Google AI Studio</a>.
                        API key disimpan terenkripsi di server.
                    </p>
                    <div class="mb-2 font-size-13">
                        Status:
                        <span id="geminiKeyStatus" class="fw-semibold {{ $geminiMaskedKey ? 'text-success' : 'text-danger' }}">
                            {{ $geminiMaskedKey ? 'Terpasang (' . $geminiMaskedKey . ')' : 'Belum diatur' }}
                        </span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">API Key</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="geminiKeyInput" autocomplete="off"
                                   placeholder="{{ $geminiMaskedKey ? 'Kosongkan jika tidak ingin mengganti' : 'AIza...' }}">
                            <button class="btn btn-outline-secondary" type="button" onclick="toggleGeminiKeyVisibility()"><i class="uil-eye"></i></button>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Model</label>
                        <div class="input-group">
                            <select class="form-select" id="geminiModelInput">
                                @php
                                    $modelOptions = collect($geminiModels);
                                    if (!$modelOptions->pluck('id')->contains($geminiModel)) {
                                        $modelOptions->prepend(['id' => $geminiModel, 'name' => $geminiModel]);
                                    }
                                @endphp
                                @foreach ($modelOptions as $m)
                                    <option value="{{ $m['id'] }}" @selected($m['id'] === $geminiModel)>{{ $m['name'] }} ({{ $m['id'] }})</option>
                                @endforeach
                            </select>
                            <button class="btn btn-outline-primary" type="button" id="geminiDetectBtn" onclick="detectGeminiModels()" title="Deteksi model dari API key">
                                <i class="uil-sync me-1"></i>Deteksi
                            </button>
                        </div>
                        <small class="text-muted" id="geminiModelHint">Daftar model otomatis dideteksi dari API key. Jika model terpilih sedang sibuk (503), sistem otomatis mencoba model flash lain.</small>
                    </div>
                    <div class="alert py-2 font-size-13 d-none mt-3 mb-0" id="geminiKeyMsg"></div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-outline-danger {{ $geminiMaskedKey ? '' : 'd-none' }}" id="geminiKeyDeleteBtn" onclick="deleteGeminiKey()">
                        <i class="uil-trash-alt me-1"></i>Hapus Key
                    </button>
                    <button type="button" class="btn btn-primary ms-auto" id="geminiKeySaveBtn" onclick="saveGeminiKey()">
                        <i class="uil-save me-1"></i>Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
@php
    $promosById = $promos->mapWithKeys(function ($p) {
        return [
            $p->id => [
                'id' => $p->id,
                'name' => $p->name,
                'content' => $p->content,
                'color' => $p->button_color,
            ],
        ];
    });
@endphp
<script>
    const AI_GENERATE_URL = @json(route('promos.ai.generate'));
    const AI_SETTINGS_URL = @json(route('promos.ai.settings'));
    const AI_DELETE_KEY_URL = @json(route('promos.ai.delete-key'));
    const AI_MODELS_URL = @json(route('promos.ai.models'));
    let geminiHasKey = @json((bool) $geminiMaskedKey);

    function openGeminiKeyModal() {
        document.getElementById('geminiKeyInput').value = '';
        document.getElementById('geminiKeyMsg').classList.add('d-none');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('geminiKeyModal')).show();
    }

    function fillGeminiModelSelect(models, selected) {
        const select = document.getElementById('geminiModelInput');
        const current = selected || select.value;
        select.innerHTML = '';
        models.forEach((m) => {
            const opt = document.createElement('option');
            opt.value = m.id;
            opt.textContent = m.name + ' (' + m.id + ')' + (m.blocked ? ' — tidak ada kuota' : '');
            select.appendChild(opt);
        });
        const ids = models.map((m) => m.id);
        select.value = ids.includes(current)
            ? current
            : (ids.includes('gemini-2.5-flash') ? 'gemini-2.5-flash' : (ids.find((id) => id.includes('flash')) || ids[0] || ''));
    }

    async function detectGeminiModels(silent = false) {
        const btn = document.getElementById('geminiDetectBtn');
        const hint = document.getElementById('geminiModelHint');
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        try {
            const data = await aiFetch(AI_MODELS_URL, 'POST', {
                api_key: document.getElementById('geminiKeyInput').value.trim(),
            });
            fillGeminiModelSelect(data.models, data.current);
            hint.textContent = data.models.length + ' model terdeteksi untuk API key ini. Jika model terpilih sedang sibuk (503), sistem otomatis mencoba model flash lain.';
        } catch (e) {
            if (!silent) showGeminiKeyMsg(e.message, false);
        } finally {
            btn.disabled = false;
            btn.innerHTML = original;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const keyModalEl = document.getElementById('geminiKeyModal');
        keyModalEl?.addEventListener('shown.bs.modal', function () {
            if (geminiHasKey) detectGeminiModels(true);
        });
        document.getElementById('geminiKeyInput')?.addEventListener('change', function () {
            if (this.value.trim().length >= 20) detectGeminiModels();
        });
    });

    function toggleGeminiKeyVisibility() {
        const input = document.getElementById('geminiKeyInput');
        input.type = input.type === 'password' ? 'text' : 'password';
    }

    function showGeminiKeyMsg(text, ok) {
        const el = document.getElementById('geminiKeyMsg');
        el.className = 'alert py-2 font-size-13 mt-3 mb-0 ' + (ok ? 'alert-success' : 'alert-danger');
        el.textContent = text;
    }

    function updateGeminiKeyStatus(masked) {
        geminiHasKey = !!masked;
        const status = document.getElementById('geminiKeyStatus');
        status.textContent = masked ? 'Terpasang (' + masked + ')' : 'Belum diatur';
        status.className = 'fw-semibold ' + (masked ? 'text-success' : 'text-danger');
        document.getElementById('geminiKeyDeleteBtn').classList.toggle('d-none', !masked);
        document.getElementById('geminiKeyInput').placeholder = masked ? 'Kosongkan jika tidak ingin mengganti' : 'AIza...';
    }

    async function aiFetch(url, method, body) {
        const res = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: body ? JSON.stringify(body) : undefined,
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        if (!res.ok) {
            const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            const err = new Error(firstError || data.message || ('Request gagal (' + res.status + ')'));
            err.data = data;
            throw err;
        }
        return data;
    }

    async function saveGeminiKey() {
        const btn = document.getElementById('geminiKeySaveBtn');
        btn.disabled = true;
        try {
            const data = await aiFetch(AI_SETTINGS_URL, 'POST', {
                api_key: document.getElementById('geminiKeyInput').value.trim(),
                model: document.getElementById('geminiModelInput').value.trim(),
            });
            updateGeminiKeyStatus(data.masked_key);
            if (data.models && data.models.length) fillGeminiModelSelect(data.models, data.model);
            document.getElementById('geminiKeyInput').value = '';
            showGeminiKeyMsg(data.message, true);
        } catch (e) {
            showGeminiKeyMsg(e.message, false);
        } finally {
            btn.disabled = false;
        }
    }

    async function deleteGeminiKey() {
        if (!confirm('Hapus API key Gemini?')) return;
        try {
            const data = await aiFetch(AI_DELETE_KEY_URL, 'DELETE');
            updateGeminiKeyStatus(null);
            showGeminiKeyMsg(data.message, true);
        } catch (e) {
            showGeminiKeyMsg(e.message, false);
        }
    }

    async function generateAiPromo() {
        if (!geminiHasKey) {
            openGeminiKeyModal();
            showGeminiKeyMsg('Set API key Gemini terlebih dahulu sebelum membuat promo dengan AI.', false);
            return;
        }

        const nameInput = document.getElementById('promoNameInput');
        const contentInput = document.getElementById('promoContentInput');
        const promoName = (nameInput?.value || '').trim();
        const currentContent = (contentInput?.value || '').trim();

        if (!promoName && !currentContent) {
            alert('Isi Nama Promo terlebih dahulu (boleh tambahkan detail promo di Isi Promo) sebelum membuat dengan AI.');
            nameInput?.focus();
            return;
        }

        const btn = document.getElementById('aiPromoGenerateBtn');
        const original = btn.innerHTML;
        btn.disabled = true;
        contentInput.readOnly = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Membuat...';
        try {
            const data = await aiFetch(AI_GENERATE_URL, 'POST', {
                promo_name: promoName,
                instruction: currentContent,
            });
            contentInput.value = data.content;
            const note = document.getElementById('aiPromoNote');
            if (note) {
                note.textContent = data.fallback
                    ? (data.switched
                        ? 'Model sebelumnya tidak punya kuota, otomatis dipindah ke ' + data.model + '.'
                        : 'Model utama sedang sibuk, pesan dibuat dengan ' + data.model + '.')
                    : 'Dibuat dengan ' + data.model + '.';
                note.classList.remove('d-none');
            }
            if (data.switched) {
                const sel = document.getElementById('geminiModelInput');
                if (sel && [...sel.options].some((o) => o.value === data.model)) sel.value = data.model;
            }
            contentInput.dispatchEvent(new Event('input', { bubbles: true }));
            if (typeof refreshPreview === 'function') refreshPreview();
        } catch (e) {
            if (e.data?.need_key) {
                openGeminiKeyModal();
                showGeminiKeyMsg(e.message, false);
            } else {
                alert(e.message);
            }
        } finally {
            btn.disabled = false;
            contentInput.readOnly = false;
            btn.innerHTML = original;
        }
    }
</script>
<script>
    const LOG_SHARE_URL = @json(route('promos.log-share'));
    const RECIPIENTS_URL_TEMPLATE = @json(route('promos.recipients', ['promo' => '__ID__']));
    const CSRF_TOKEN = @json(csrf_token());
    const DEFAULT_PROMO_COLOR = @json(\App\Models\Promo::DEFAULT_COLOR);
    const MAX_ACTIVE_PROMOS = @json(\App\Models\Promo::MAX_ACTIVE_PROMOS);
    const PROMOS_BY_ID = @json($promosById);
    const SAMPLE_DATA = {
        customerName: @json($sampleCustomerName),
        productName: @json($sampleProductName),
        packetName: @json($samplePacketName),
        trxDate: @json($sampleDate),
        receiptCode: @json($sampleNota),
    };

    function buildPromoMessage(promoName, promoContent, data) {
        const name = (promoName || '').trim();
        const content = (promoContent || '').trim();
        if (!name && !content) {
            return '';
        }

        const replacements = {
            '{nama}': data.customerName || 'Pelanggan',
            '{produk}': data.productName || '-',
            '{paket}': data.packetName || '-',
            '{tanggal}': data.trxDate || '-',
            '{nota}': data.receiptCode || '-',
        };

        const applyVars = (str) => {
            let out = str;
            for (const [k, v] of Object.entries(replacements)) {
                out = out.split(k).join(v);
            }
            return out;
        };

        const hasNamePlaceholder = content.includes('{nama}');
        const renderedName = applyVars(name);
        const renderedContent = applyVars(content);

        const parts = [];
        if (!hasNamePlaceholder) {
            parts.push('Halo Kak *' + (data.customerName || 'Pelanggan') + '*');
        }
        if (renderedName) {
            parts.push('*' + renderedName + '*');
        }
        if (renderedContent) {
            parts.push(renderedContent);
        }

        return parts.join('\n\n');
    }

    function refreshPreview() {
        const promoName = document.getElementById('promoNameInput')?.value || '';
        const promoContent = document.getElementById('promoContentInput')?.value || '';
        const previewEl = document.getElementById('waMessagePreview');
        const previewLabelEl = document.getElementById('promoColorPreviewLabel');

        if (previewLabelEl) {
            previewLabelEl.textContent = promoName.trim() || 'Preview Promo';
        }
        if (!previewEl) return;

        const sampleMsg = buildPromoMessage(promoName, promoContent, SAMPLE_DATA);
        previewEl.textContent = sampleMsg || 'Isi Nama Promo dan Isi Promo untuk melihat preview pesan WhatsApp...';
    }

    function setPromoColor(color) {
        const normalized = /^#[0-9A-Fa-f]{6}$/.test((color || '').trim())
            ? color.trim().toLowerCase()
            : DEFAULT_PROMO_COLOR;

        const colorInput = document.getElementById('promoColorInput');
        const previewBtn = document.getElementById('promoColorPreviewBtn');
        const hexLabel = document.getElementById('promoColorHexLabel');

        if (colorInput) colorInput.value = normalized;
        if (previewBtn) previewBtn.style.setProperty('--wa-btn-color', normalized);
        if (hexLabel) hexLabel.textContent = normalized;

        document.querySelectorAll('.js-color-swatch').forEach((swatch) => {
            swatch.classList.toggle('is-active', (swatch.dataset.color || '').toLowerCase() === normalized);
        });
    }

    function showPromoLimitPopup(customMessage) {
        const defaultMsg = 'Maksimal hanya ' + MAX_ACTIVE_PROMOS + ' promo yang dapat diaktifkan bersamaan. Nonaktifkan salah satu promo terlebih dahulu untuk mengaktifkan promo ini.';
        const modalEl = document.getElementById('promoLimitModal');
        const msgEl = document.getElementById('promoLimitModalMessage');

        if (msgEl) {
            msgEl.textContent = customMessage || defaultMsg;
        }

        if (modalEl && window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else {
            alert(customMessage || defaultMsg);
        }
    }

    function applyPromoActiveUi(promoId, isActive, promoName) {
        const card = document.querySelector('.promo-item-card[data-promo-card-id="' + promoId + '"]');
        if (card) {
            card.classList.toggle('is-disabled', !isActive);
            const badge = card.querySelector('.js-promo-disabled-badge');
            if (badge) badge.classList.toggle('d-none', isActive);
            const switchEl = card.querySelector('.js-promo-toggle-switch');
            if (switchEl) {
                switchEl.checked = isActive;
                const actionLabel = (isActive ? 'Nonaktifkan promo ' : 'Aktifkan promo ') + (promoName || '');
                switchEl.setAttribute('aria-label', actionLabel);
                if (switchEl.parentElement) {
                    switchEl.parentElement.setAttribute('title', isActive ? 'Nonaktifkan Promo' : 'Aktifkan Promo');
                }
            }
        }

        document.querySelectorAll('.js-wa-share-btn[data-promo-id="' + promoId + '"]').forEach((btn) => {
            btn.classList.toggle('d-none', !isActive);
        });

        const activeCount = document.querySelectorAll('.js-promo-toggle-switch:checked').length;
        const countEl = document.getElementById('activePromoCount');
        if (countEl) {
            countEl.textContent = String(activeCount);
        }

        const hasAnyActive = activeCount > 0;
        document.querySelectorAll('.js-all-promos-disabled-msg').forEach((msg) => {
            msg.classList.toggle('d-none', hasAnyActive);
        });
    }

    function togglePromoStatus(switchEl) {
        const promoId = switchEl.dataset.promoId;
        const promoName = switchEl.dataset.promoName || '';
        const toggleUrl = switchEl.dataset.toggleUrl;
        const newState = switchEl.checked;

        if (newState) {
            const activeCount = document.querySelectorAll('.js-promo-toggle-switch:checked').length;
            if (activeCount > MAX_ACTIVE_PROMOS) {
                switchEl.checked = false;
                showPromoLimitPopup();
                return;
            }
        }

        // Langsung update UI secara instan tanpa reload halaman
        applyPromoActiveUi(promoId, newState, promoName);

        fetch(toggleUrl, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify({ is_active: newState }),
        })
        .then(async (res) => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                const err = new Error(data.message || 'Toggle failed');
                err.limitReached = Boolean(data.limit_reached);
                throw err;
            }
            return data;
        })
        .catch((err) => {
            // Kembalikan state jika gagal tersimpan ke server
            applyPromoActiveUi(promoId, !newState, promoName);
            if (err && err.limitReached) {
                showPromoLimitPopup(err.message);
            } else {
                alert('Gagal mengubah status promo. Silakan coba lagi.');
            }
        });
    }

    function editPromo(id) {
        const promo = PROMOS_BY_ID[String(id)] || PROMOS_BY_ID[id];
        if (!promo) return;

        const form = document.getElementById('promoForm');
        const methodInput = document.getElementById('promoFormMethod');
        const nameInput = document.getElementById('promoNameInput');
        const contentInput = document.getElementById('promoContentInput');
        const heading = document.getElementById('promoFormHeading');
        const submitBtn = document.getElementById('promoSubmitBtn');
        const cancelBtn = document.getElementById('btnCancelEdit');

        form.action = form.dataset.updateUrlTemplate.replace('__ID__', promo.id);
        methodInput.value = 'PUT';
        nameInput.value = promo.name || '';
        contentInput.value = promo.content || '';
        setPromoColor(promo.color || DEFAULT_PROMO_COLOR);
        heading.textContent = 'Edit Promo';
        submitBtn.innerHTML = '<i class="uil-save me-1"></i>Simpan Perubahan';
        cancelBtn.classList.remove('d-none');

        document.querySelectorAll('.promo-item-card').forEach((c) => {
            c.classList.toggle('is-editing', String(c.dataset.promoCardId) === String(promo.id));
        });

        refreshPreview();
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        nameInput.focus();
    }

    function resetPromoForm() {
        const form = document.getElementById('promoForm');
        const methodInput = document.getElementById('promoFormMethod');
        const nameInput = document.getElementById('promoNameInput');
        const contentInput = document.getElementById('promoContentInput');
        const heading = document.getElementById('promoFormHeading');
        const submitBtn = document.getElementById('promoSubmitBtn');
        const cancelBtn = document.getElementById('btnCancelEdit');

        form.action = form.dataset.storeUrl;
        methodInput.value = 'POST';
        nameInput.value = '';
        contentInput.value = '';
        setPromoColor(DEFAULT_PROMO_COLOR);
        heading.textContent = 'Tambah Promo Baru';
        submitBtn.innerHTML = '<i class="uil-plus-circle me-1"></i>Tambah Promo';
        cancelBtn.classList.add('d-none');

        document.querySelectorAll('.promo-item-card').forEach((c) => c.classList.remove('is-editing'));

        refreshPreview();
        nameInput.focus();
    }

    // =========================================================================
    // KIRIM 1 PROMO KE BANYAK NOMOR TERPILIH (BROADCAST)
    // =========================================================================
    const broadcastState = {
        promo: null,
        allRecipients: [],
        filteredRecipients: [],
        selectedIds: new Set(),
        queue: [],
        currentIndex: 0,
    };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function markTableShareSent(transactionId, promoId, sharedAt) {
        const btn = document.querySelector(
            '.js-wa-share-btn[data-transaction-id="' + transactionId + '"][data-promo-id="' + promoId + '"]'
        );
        if (btn) {
            const promoName = btn.dataset.promoName || '';
            btn.classList.add('is-sent');
            if (!btn.querySelector('.js-sent-icon')) {
                const badge = document.createElement('span');
                badge.className = 'wa-sent-badge js-sent-icon';
                badge.innerHTML = '<i class="uil uil-check"></i>';
                btn.appendChild(badge);
            }
            const newTitle = 'Promo: ' + promoName + ' (Terkirim ' + sharedAt + ')';
            btn.setAttribute('title', newTitle);
            btn.setAttribute('data-bs-original-title', newTitle);
            if (window.bootstrap && bootstrap.Tooltip) {
                const tip = bootstrap.Tooltip.getInstance(btn);
                if (tip) {
                    tip.setContent ? tip.setContent({ '.tooltip-inner': newTitle }) : tip.dispose();
                    bootstrap.Tooltip.getOrCreateInstance(btn);
                }
            }
        }

        const countEl = document.querySelector('.js-promo-share-count[data-promo-id="' + promoId + '"]');
        if (countEl) {
            countEl.textContent = String((parseInt(countEl.textContent, 10) || 0) + 1);
        }
    }

    function buildRecipientWaUrl(promo, recipient) {
        const msg = buildPromoMessage(promo.name, promo.content, {
            customerName: recipient.customer_name,
            productName: recipient.product_name,
            packetName: recipient.packet_name,
            trxDate: recipient.trx_date,
            receiptCode: recipient.receipt_code,
        });
        return 'https://api.whatsapp.com/send?phone=' + encodeURIComponent(recipient.phone_normalized)
            + '&text=' + encodeURIComponent(msg);
    }

    function showBroadcastStep(step) {
        const isSelect = step === 'select';
        document.getElementById('broadcastStepSelect')?.classList.toggle('d-none', !isSelect);
        document.getElementById('broadcastFooterSelect')?.classList.toggle('d-none', !isSelect);
        document.getElementById('broadcastStepSend')?.classList.toggle('d-none', isSelect);
        document.getElementById('broadcastFooterSend')?.classList.toggle('d-none', isSelect);
    }

    function updateBroadcastSelectionCounter() {
        const count = broadcastState.selectedIds.size;
        const total = broadcastState.allRecipients.length;
        const textEl = document.getElementById('broadcastSelectedCountText');
        const startCountEl = document.getElementById('broadcastStartCount');
        const startBtn = document.getElementById('btnBroadcastStartQueue');

        if (textEl) {
            textEl.textContent = count + ' nomor dipilih dari ' + total + ' pelanggan';
        }
        if (startCountEl) {
            startCountEl.textContent = String(count);
        }
        if (startBtn) {
            startBtn.disabled = count === 0;
        }
    }

    function resetBroadcastFilters() {
        const searchEl = document.getElementById('broadcastSearchInput');
        const startEl = document.getElementById('broadcastStartDate');
        const endEl = document.getElementById('broadcastEndDate');
        const unsentEl = document.getElementById('broadcastOnlyUnsentCheck');
        if (searchEl) searchEl.value = '';
        if (startEl) startEl.value = '';
        if (endEl) endEl.value = '';
        if (unsentEl) unsentEl.checked = false;
        renderBroadcastRecipientList();
    }

    function renderBroadcastRecipientList() {
        const listEl = document.getElementById('broadcastRecipientsList');
        if (!listEl) return;

        const keyword = (document.getElementById('broadcastSearchInput')?.value || '').trim().toLowerCase();
        const startDate = document.getElementById('broadcastStartDate')?.value || '';
        const endDate = document.getElementById('broadcastEndDate')?.value || '';
        const onlyUnsent = Boolean(document.getElementById('broadcastOnlyUnsentCheck')?.checked);

        const filtered = broadcastState.allRecipients.filter((r) => {
            if (onlyUnsent && r.sent_at) return false;
            if (startDate && r.trx_date_iso && r.trx_date_iso < startDate) return false;
            if (endDate && r.trx_date_iso && r.trx_date_iso > endDate) return false;
            if (keyword) {
                const hay = (r.customer_name + ' ' + r.phone_display + ' ' + r.phone_normalized).toLowerCase();
                if (!hay.includes(keyword)) return false;
            }
            return true;
        });

        broadcastState.filteredRecipients = filtered;

        if (filtered.length === 0) {
            listEl.innerHTML = '<div class="text-center text-muted py-4 font-size-13">Tidak ada nomor pelanggan yang cocok dengan filter.</div>';
            updateBroadcastSelectionCounter();
            return;
        }

        listEl.innerHTML = filtered.map((r) => {
            const isChecked = broadcastState.selectedIds.has(r.transaction_id);
            const statusBadge = r.sent_at
                ? '<span class="badge bg-soft-success text-success font-size-11 flex-shrink-0"><i class="uil uil-check me-1"></i>Terkirim ' + escapeHtml(r.sent_at) + '</span>'
                : '<span class="badge bg-soft-secondary text-secondary font-size-11 flex-shrink-0">Belum dikirim</span>';

            return `
                <label class="broadcast-recipient-item mb-0 ${isChecked ? 'is-selected' : ''}" data-tx-id="${r.transaction_id}">
                    <input type="checkbox"
                           class="form-check-input mt-0 flex-shrink-0"
                           value="${r.transaction_id}"
                           ${isChecked ? 'checked' : ''}
                           onchange="toggleBroadcastRecipient(${r.transaction_id}, this.checked, this)">
                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="fw-semibold font-size-13 text-truncate">${escapeHtml(r.customer_name)}</div>
                        <div class="text-muted font-size-12">
                            <i class="bx bx-phone me-1"></i>${escapeHtml(r.phone_display)}
                            &middot; ${escapeHtml(r.trx_date)}
                        </div>
                    </div>
                    ${statusBadge}
                </label>
            `;
        }).join('');

        updateBroadcastSelectionCounter();
    }

    function toggleBroadcastRecipient(transactionId, checked, checkboxEl) {
        if (checked) {
            broadcastState.selectedIds.add(Number(transactionId));
        } else {
            broadcastState.selectedIds.delete(Number(transactionId));
        }
        const label = checkboxEl?.closest('.broadcast-recipient-item');
        if (label) {
            label.classList.toggle('is-selected', checked);
        }
        updateBroadcastSelectionCounter();
    }

    function selectVisibleBroadcastRecipients() {
        broadcastState.filteredRecipients.forEach((r) => {
            broadcastState.selectedIds.add(Number(r.transaction_id));
        });
        renderBroadcastRecipientList();
    }

    function clearBroadcastSelections() {
        broadcastState.selectedIds.clear();
        renderBroadcastRecipientList();
    }

    function openBroadcastModal(promoId) {
        const promo = PROMOS_BY_ID[String(promoId)] || PROMOS_BY_ID[promoId];
        if (!promo) return;

        broadcastState.promo = promo;
        broadcastState.allRecipients = [];
        broadcastState.filteredRecipients = [];
        broadcastState.selectedIds.clear();
        broadcastState.queue = [];
        broadcastState.currentIndex = 0;

        const badgeEl = document.getElementById('broadcastPromoBadge');
        const titleEl = document.getElementById('broadcastPromoModalLabel');
        const subEl = document.getElementById('broadcastPromoSubtitle');
        const listEl = document.getElementById('broadcastRecipientsList');
        const loadingEl = document.getElementById('broadcastRecipientsLoading');

        if (badgeEl) badgeEl.style.backgroundColor = promo.color || DEFAULT_PROMO_COLOR;
        if (titleEl) titleEl.textContent = 'Kirim: ' + promo.name;
        if (subEl) subEl.textContent = 'Pilih nomor pelanggan yang ingin dikirimi promo ini';
        if (listEl) listEl.innerHTML = '';
        if (loadingEl) loadingEl.classList.remove('d-none');

        resetBroadcastFilters();
        showBroadcastStep('select');
        updateBroadcastSelectionCounter();

        const modalEl = document.getElementById('broadcastPromoModal');
        if (modalEl && window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }

        const url = RECIPIENTS_URL_TEMPLATE.replace('__ID__', promo.id);
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then((res) => {
                if (!res.ok) throw new Error('Failed to load recipients');
                return res.json();
            })
            .then((data) => {
                broadcastState.allRecipients = Array.isArray(data.recipients) ? data.recipients : [];
                if (loadingEl) loadingEl.classList.add('d-none');
                renderBroadcastRecipientList();
            })
            .catch(() => {
                if (loadingEl) loadingEl.classList.add('d-none');
                if (listEl) {
                    listEl.innerHTML = '<div class="text-center text-danger py-4 font-size-13">Gagal memuat daftar nomor pelanggan. Silakan coba lagi.</div>';
                }
            });
    }

    function startBroadcastQueue() {
        if (!broadcastState.promo || broadcastState.selectedIds.size === 0) return;

        broadcastState.queue = broadcastState.allRecipients
            .filter((r) => broadcastState.selectedIds.has(Number(r.transaction_id)))
            .map((r) => ({
                recipient: r,
                status: 'pending', // 'pending' | 'sent' | 'skipped'
            }));

        broadcastState.currentIndex = 0;
        showBroadcastStep('send');
        renderBroadcastQueueView();
    }

    function backToBroadcastSelect() {
        showBroadcastStep('select');
        renderBroadcastRecipientList();
    }

    function findNextPendingIndex(fromIndex) {
        for (let i = fromIndex; i < broadcastState.queue.length; i++) {
            if (broadcastState.queue[i].status === 'pending') return i;
        }
        for (let i = 0; i < fromIndex; i++) {
            if (broadcastState.queue[i].status === 'pending') return i;
        }
        return -1;
    }

    function jumpToBroadcastQueueIndex(idx) {
        if (idx >= 0 && idx < broadcastState.queue.length) {
            broadcastState.currentIndex = idx;
            renderBroadcastQueueView();
        }
    }

    function renderBroadcastQueueView() {
        const total = broadcastState.queue.length;
        const sentCount = broadcastState.queue.filter((item) => item.status === 'sent').length;
        const pendingCount = broadcastState.queue.filter((item) => item.status === 'pending').length;
        const pct = total > 0 ? Math.round((sentCount / total) * 100) : 0;

        const progressText = document.getElementById('broadcastProgressText');
        const progressBar = document.getElementById('broadcastProgressBar');
        const currentCard = document.getElementById('broadcastCurrentCard');
        const doneAlert = document.getElementById('broadcastDoneAlert');
        const openAllBtn = document.getElementById('btnBroadcastOpenAll');

        if (progressText) progressText.textContent = sentCount + ' / ' + total + ' terkirim';
        if (progressBar) progressBar.style.width = pct + '%';
        if (openAllBtn) openAllBtn.disabled = pendingCount === 0;

        const currentItem = broadcastState.queue[broadcastState.currentIndex];
        const allDone = pendingCount === 0;

        if (doneAlert) doneAlert.classList.toggle('d-none', !allDone);
        if (currentCard) {
            if (!currentItem) {
                currentCard.classList.add('d-none');
            } else {
                currentCard.classList.remove('d-none');
                const r = currentItem.recipient;
                document.getElementById('broadcastCurrentCustomerName').textContent = r.customer_name;
                document.getElementById('broadcastCurrentCustomerPhone').textContent = r.phone_display + ' · ' + r.trx_date;
                document.getElementById('broadcastCurrentPreview').textContent = buildPromoMessage(
                    broadcastState.promo.name,
                    broadcastState.promo.content,
                    {
                        customerName: r.customer_name,
                        productName: r.product_name,
                        packetName: r.packet_name,
                        trxDate: r.trx_date,
                        receiptCode: r.receipt_code,
                    }
                );
                const sendBtn = document.getElementById('btnBroadcastSendNext');
                if (sendBtn) {
                    const label = currentItem.status === 'sent'
                        ? 'Kirim Ulang ke ' + r.customer_name
                        : 'Kirim WA (' + (broadcastState.currentIndex + 1) + '/' + total + ') & Lanjut';
                    sendBtn.innerHTML = '<i class="uil uil-whatsapp me-1"></i>' + escapeHtml(label);
                }
            }
        }

        const queueListEl = document.getElementById('broadcastQueueList');
        if (queueListEl) {
            queueListEl.innerHTML = broadcastState.queue.map((item, idx) => {
                const isCurrent = idx === broadcastState.currentIndex;
                let badge = '<span class="badge bg-soft-secondary text-secondary font-size-11">Menunggu</span>';
                if (item.status === 'sent') {
                    badge = '<span class="badge bg-success font-size-11"><i class="uil uil-check me-1"></i>Terkirim</span>';
                } else if (item.status === 'skipped') {
                    badge = '<span class="badge bg-soft-warning text-warning font-size-11">Dilewati</span>';
                }

                return `
                    <div class="broadcast-queue-item ${isCurrent ? 'is-current' : ''} ${item.status === 'sent' ? 'is-done' : ''}"
                         onclick="jumpToBroadcastQueueIndex(${idx})">
                        <div class="text-truncate">
                            <span class="text-muted me-1">#${idx + 1}</span>
                            <span class="fw-semibold">${escapeHtml(item.recipient.customer_name)}</span>
                            <span class="text-muted ms-1">(${escapeHtml(item.recipient.phone_display)})</span>
                        </div>
                        <div class="flex-shrink-0">${badge}</div>
                    </div>
                `;
            }).join('');
        }
    }

    function sendCurrentBroadcastRecipient() {
        const item = broadcastState.queue[broadcastState.currentIndex];
        if (!item || !broadcastState.promo) return;

        const r = item.recipient;
        const promo = broadcastState.promo;
        const waUrl = buildRecipientWaUrl(promo, r);
        window.open(waUrl, '_blank', 'noopener');

        item.status = 'sent';

        fetch(LOG_SHARE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify({
                promo_id: promo.id,
                transaction_id: r.transaction_id,
            }),
        })
        .then((res) => res.json())
        .then((data) => {
            if (data && data.success) {
                r.sent_at = data.shared_at;
                markTableShareSent(r.transaction_id, promo.id, data.shared_at);
            }
        })
        .catch(() => {});

        const nextIdx = findNextPendingIndex(broadcastState.currentIndex + 1);
        if (nextIdx !== -1) {
            broadcastState.currentIndex = nextIdx;
        }
        renderBroadcastQueueView();
    }

    function skipCurrentBroadcastRecipient() {
        const item = broadcastState.queue[broadcastState.currentIndex];
        if (!item) return;

        if (item.status === 'pending') {
            item.status = 'skipped';
        }
        const nextIdx = findNextPendingIndex(broadcastState.currentIndex + 1);
        if (nextIdx !== -1) {
            broadcastState.currentIndex = nextIdx;
        }
        renderBroadcastQueueView();
    }

    function openAllRemainingBroadcastTabs() {
        const promo = broadcastState.promo;
        if (!promo) return;

        const pendingItems = broadcastState.queue.filter((item) => item.status === 'pending');
        if (pendingItems.length === 0) return;

        if (pendingItems.length > 5) {
            const ok = confirm('Akan membuka ' + pendingItems.length + ' tab WhatsApp sekaligus. Pastikan pop-up browser diizinkan untuk situs ini. Lanjutkan?');
            if (!ok) return;
        }

        const txIds = [];
        pendingItems.forEach((item, index) => {
            const r = item.recipient;
            item.status = 'sent';
            txIds.push(r.transaction_id);

            const waUrl = buildRecipientWaUrl(promo, r);
            setTimeout(() => {
                window.open(waUrl, '_blank', 'noopener');
            }, index * 250);
        });

        fetch(LOG_SHARE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify({
                promo_id: promo.id,
                transaction_ids: txIds,
            }),
        })
        .then((res) => res.json())
        .then((data) => {
            if (data && data.success) {
                pendingItems.forEach((item) => {
                    item.recipient.sent_at = data.shared_at;
                    markTableShareSent(item.recipient.transaction_id, promo.id, data.shared_at);
                });
            }
        })
        .catch(() => {});

        renderBroadcastQueueView();
    }

    document.addEventListener('DOMContentLoaded', function () {
        const nameInput = document.getElementById('promoNameInput');
        const contentInput = document.getElementById('promoContentInput');

        if (nameInput) nameInput.addEventListener('input', refreshPreview);
        if (contentInput) contentInput.addEventListener('input', refreshPreview);

        refreshPreview();

        // Inisialisasi Bootstrap tooltip agar keterangan nama promo langsung muncul saat hover ikon WA
        if (window.bootstrap && bootstrap.Tooltip) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                bootstrap.Tooltip.getOrCreateInstance(el);
            });
        }

        document.querySelectorAll('.js-wa-share-btn').forEach((btn) => {
            btn.addEventListener('click', function () {
                const promoId = this.dataset.promoId;
                const transactionId = this.dataset.transactionId;

                if (promoId && transactionId) {
                    fetch(LOG_SHARE_URL, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                        },
                        body: JSON.stringify({
                            promo_id: promoId,
                            transaction_id: transactionId,
                        }),
                    })
                    .then((r) => r.json())
                    .then((res) => {
                        if (res && res.success) {
                            markTableShareSent(transactionId, promoId, res.shared_at);
                        }
                    })
                    .catch(() => {});
                }
            });
        });
    });
</script>
@endsection
