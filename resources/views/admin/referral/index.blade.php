@extends('layouts.master')

@section('title')
    Kode Referral
@endsection

@section('content')
    @component('common-components.breadcrumb')
        @slot('pagetitle') Management Data @endslot
        @slot('title') Kode Referral @endslot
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

    {{-- RINGKASAN KODE REFERRAL --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="card h-100 mb-0">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div>
                            <h4 class="mb-1 mt-0">{{ $stats['total'] }}</h4>
                            <p class="text-muted mb-0">Total Kode Referral</p>
                        </div>
                        <div class="avatar-sm flex-shrink-0">
                            <span class="avatar-title rounded-circle bg-soft-primary text-primary font-size-20">
                                <i class="uil-ticket"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="card h-100 mb-0">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div>
                            <h4 class="mb-1 mt-0 text-success">{{ $stats['available'] }}</h4>
                            <p class="text-muted mb-0">Kode Tersedia (Aktif)</p>
                        </div>
                        <div class="avatar-sm flex-shrink-0">
                            <span class="avatar-title rounded-circle bg-soft-success text-success font-size-20">
                                <i class="uil-check-circle"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="card h-100 mb-0">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div>
                            <h4 class="mb-1 mt-0 text-info">{{ $stats['used'] }}</h4>
                            <p class="text-muted mb-0">Sudah Dipakai (1x)</p>
                        </div>
                        <div class="avatar-sm flex-shrink-0">
                            <span class="avatar-title rounded-circle bg-soft-info text-info font-size-20">
                                <i class="uil-award"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="card h-100 mb-0">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div>
                            <h4 class="mb-1 mt-0 text-secondary">{{ $stats['inactive'] }}</h4>
                            <p class="text-muted mb-0">Kode Nonaktif</p>
                        </div>
                        <div class="avatar-sm flex-shrink-0">
                            <span class="avatar-title rounded-circle bg-soft-secondary text-secondary font-size-20">
                                <i class="uil-ban"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- BUAT & GENERATE KODE REFERRAL (BONUS CUSTOM) --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card mb-0">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h4 class="card-title mb-0">
                            <i class="uil-ticket text-primary me-1"></i>Buat &amp; Generate Kode Referral
                        </h4>
                    </div>

                    <div class="row g-3">
                        {{-- Generate otomatis dari transaksi sebelumnya --}}
                        <div class="col-lg-4">
                            <div class="p-3 bg-light rounded h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="fw-semibold font-size-13 mb-2">
                                        <i class="uil-sync text-primary me-1"></i>Generate Otomatis per Customer
                                    </div>
                                    <p class="text-muted font-size-12 mb-3">
                                        Buat kode referral otomatis untuk semua customer yang sudah pernah transaksi namun belum memiliki kode aktif.
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('referrals.generate') }}" class="d-flex flex-column gap-2">
                                    @csrf
                                    <div>
                                        <label for="defaultCustomBonusInput" class="form-label font-size-12 fw-semibold mb-1">Bonus Custom Default (Opsional)</label>
                                        <input type="text"
                                               id="defaultCustomBonusInput"
                                               name="default_custom_bonus"
                                               class="form-control form-control-sm"
                                               value="{{ old('default_custom_bonus') }}"
                                               maxlength="255"
                                               placeholder="Misal: Gratis Tambah Background">
                                        <div class="form-text font-size-11">Tulis bonus custom bebas (kosong = fleksibel)</div>
                                    </div>
                                    <div class="d-grid mt-1">
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="uil-bolt me-1"></i>Generate Otomatis
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- Buat kode referral manual / custom bonus --}}
                        <div class="col-lg-8">
                            <form method="POST" action="{{ route('referrals.store') }}">
                                @csrf
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label for="ownerNameInput" class="form-label font-size-13 fw-semibold">Nama Customer <span class="text-danger">*</span></label>
                                        <input type="text"
                                               id="ownerNameInput"
                                               name="owner_name"
                                               class="form-control form-control-sm"
                                               value="{{ old('owner_name') }}"
                                               placeholder="Nama pemilik kode"
                                               required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="ownerPhoneInput" class="form-label font-size-13 fw-semibold">No. WhatsApp (Opsional)</label>
                                        <input type="text"
                                               id="ownerPhoneInput"
                                               name="owner_phone"
                                               class="form-control form-control-sm"
                                               value="{{ old('owner_phone') }}"
                                               placeholder="08xxxxxxxxxx">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="customCodeInput" class="form-label font-size-13 fw-semibold">Kode Referral (Opsional)</label>
                                        <input type="text"
                                               id="customCodeInput"
                                               name="code"
                                               class="form-control form-control-sm text-uppercase"
                                               value="{{ old('code') }}"
                                               maxlength="40"
                                               placeholder="Kosongkan = otomatis">
                                    </div>
                                    <div class="col-md-8">
                                        <label for="customBonusInput" class="form-label font-size-13 fw-semibold">Bonus Custom</label>
                                        <input type="text"
                                               id="customBonusInput"
                                               name="custom_bonus_label"
                                               class="form-control form-control-sm"
                                               value="{{ old('custom_bonus_label') }}"
                                               maxlength="255"
                                               placeholder="Tulis bonus custom (misal: Gratis Tambah Background, Gratis Cetak 4R, dll.)">
                                        <div class="form-text font-size-11">Kosongkan jika bonus bebas/fleksibel</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="expiresAtInput" class="form-label font-size-13 fw-semibold">Batas Waktu (Opsional)</label>
                                        <input type="date"
                                               id="expiresAtInput"
                                               name="expires_at"
                                               class="form-control form-control-sm"
                                               value="{{ old('expires_at') }}"
                                               title="Kosongkan agar berlaku selamanya">
                                        <div class="form-text font-size-11">Kosong = berlaku kapan saja</div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-3">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="uil-plus-circle me-1"></i>Simpan Kode Referral
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TABEL DAFTAR KODE REFERRAL (LIVE SEARCH) --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <h4 class="card-title mb-0">Daftar Kode Referral</h4>
                            <span id="referralTotalBadge" class="badge bg-soft-primary text-primary font-size-12">
                                {{ $referralCodes->total() }}
                            </span>
                        </div>
                        <form id="referralSearchForm" method="GET" action="{{ route('referrals.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                            <div class="input-group input-group-sm" style="width: 260px;">
                                <span class="input-group-text bg-white">
                                    <i id="refSearchIcon" class="uil-search text-muted"></i>
                                    <span id="refSearchSpinner" class="spinner-border spinner-border-sm text-primary d-none" role="status"></span>
                                </span>
                                <input type="text"
                                       id="referralSearchInput"
                                       name="search"
                                       value="{{ request('search') }}"
                                       class="form-control"
                                       placeholder="Cari kode / nama / HP / bonus..."
                                       autocomplete="off">
                                <button type="button"
                                        id="refSearchClear"
                                        class="btn btn-outline-secondary {{ $hasFilter ? '' : 'd-none' }}"
                                        title="Reset pencarian & filter">
                                    <i class="uil-times"></i>
                                </button>
                            </div>
                            <select id="referralStatusFilter" name="status" class="form-select form-select-sm" style="width: auto;">
                                <option value="">Semua Status</option>
                                <option value="available" {{ $statusFilter === 'available' ? 'selected' : '' }}>Tersedia</option>
                                <option value="used" {{ $statusFilter === 'used' ? 'selected' : '' }}>Sudah Dipakai</option>
                                <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                        </form>
                    </div>

                    <div id="referralTableContainer">
                        @include('admin.referral.partials.table', [
                            'referralCodes' => $referralCodes,
                            'referralService' => $referralService,
                            'hasFilter' => $hasFilter,
                        ])
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
<script>
    function copyReferralCode(code, btnEl) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(() => {
                const icon = btnEl.querySelector('i');
                if (icon) {
                    icon.className = 'uil-check text-success';
                    setTimeout(() => { icon.className = 'uil-copy'; }, 1500);
                }
            });
        }
    }

    // Live Search & Filter untuk Daftar Kode Referral
    (function () {
        const form = document.getElementById('referralSearchForm');
        const searchInput = document.getElementById('referralSearchInput');
        const statusSelect = document.getElementById('referralStatusFilter');
        const clearBtn = document.getElementById('refSearchClear');
        const searchIcon = document.getElementById('refSearchIcon');
        const searchSpinner = document.getElementById('refSearchSpinner');
        const tableContainer = document.getElementById('referralTableContainer');
        const totalBadge = document.getElementById('referralTotalBadge');
        const baseUrl = @json(route('referrals.index'));

        if (!form || !searchInput || !statusSelect || !tableContainer) return;

        let debounceTimer = null;
        let abortController = null;

        function setLoading(isLoading) {
            if (searchIcon) searchIcon.classList.toggle('d-none', isLoading);
            if (searchSpinner) searchSpinner.classList.toggle('d-none', !isLoading);
            tableContainer.style.opacity = isLoading ? '0.6' : '1';
        }

        function syncClearVisibility() {
            const hasVal = searchInput.value.trim() !== '' || statusSelect.value !== '';
            if (clearBtn) clearBtn.classList.toggle('d-none', !hasVal);
        }

        async function fetchReferrals(targetUrl = null) {
            if (abortController) abortController.abort();
            abortController = new AbortController();

            let urlObj;
            if (targetUrl) {
                urlObj = new URL(targetUrl, window.location.origin);
            } else {
                urlObj = new URL(baseUrl, window.location.origin);
                const q = searchInput.value.trim();
                const st = statusSelect.value;
                if (q !== '') urlObj.searchParams.set('search', q);
                if (st !== '') urlObj.searchParams.set('status', st);
            }

            syncClearVisibility();
            setLoading(true);

            try {
                const fetchUrl = new URL(urlObj.toString());
                fetchUrl.searchParams.set('partial', '1');

                const res = await fetch(fetchUrl.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    signal: abortController.signal,
                });

                if (!res.ok) throw new Error('Gagal memuat data referral.');
                const data = await res.json();

                tableContainer.innerHTML = data.html ?? '';
                if (totalBadge && typeof data.total !== 'undefined') {
                    totalBadge.textContent = data.total;
                }

                // Sinkronkan URL browser tanpa param internal `partial`
                urlObj.searchParams.delete('partial');
                const cleanUrl = urlObj.pathname + (urlObj.searchParams.toString() ? '?' + urlObj.searchParams.toString() : '');
                window.history.replaceState(null, '', cleanUrl);
            } catch (err) {
                if (err.name === 'AbortError') return;
                console.error('Live search referral error:', err);
            } finally {
                setLoading(false);
            }
        }

        searchInput.addEventListener('input', function () {
            syncClearVisibility();
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => fetchReferrals(), 250);
        });

        statusSelect.addEventListener('change', function () {
            clearTimeout(debounceTimer);
            fetchReferrals();
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            clearTimeout(debounceTimer);
            fetchReferrals();
        });

        clearBtn?.addEventListener('click', function () {
            searchInput.value = '';
            statusSelect.value = '';
            clearTimeout(debounceTimer);
            fetchReferrals();
            searchInput.focus();
        });

        // AJAX pagination di dalam tabel
        tableContainer.addEventListener('click', function (e) {
            const link = e.target.closest('.pagination a');
            if (!link || !link.href) return;
            e.preventDefault();
            fetchReferrals(link.href);
        });
    })();
</script>
@endsection
