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
                            <h4 class="mb-1 mt-0">{{ $stats['bonuses_active'] }}</h4>
                            <p class="text-muted mb-0">Pilihan Bonus Aktif</p>
                        </div>
                        <div class="avatar-sm flex-shrink-0">
                            <span class="avatar-title rounded-circle bg-soft-warning text-warning font-size-20">
                                <i class="uil-gift"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- BAGIAN ATAS: BUAT / GENERATE KODE REFERRAL & KELOLA PILIHAN BONUS --}}
    <div class="row g-3 mb-4">
        {{-- CARD 1: GENERATE OTOMATIS & BUAT MANUAL --}}
        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h4 class="card-title mb-3">
                        <i class="uil-ticket text-primary me-1"></i>Buat &amp; Generate Kode Referral
                    </h4>

                    {{-- Generate otomatis dari transaksi sebelumnya --}}
                    <div class="p-3 bg-light rounded mb-3">
                        <div class="fw-semibold font-size-13 mb-2">
                            <i class="uil-sync text-primary me-1"></i>Generate Otomatis per Customer (dari Riwayat Transaksi)
                        </div>
                        <form method="POST" action="{{ route('referrals.generate') }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-sm-7">
                                <label class="form-label font-size-12 mb-1">Bonus Default</label>
                                <select name="default_bonus_id" class="form-select form-select-sm">
                                    <option value="">Bebas Pilih Pelanggan (Fleksibel)</option>
                                    @foreach($activeBonuses as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-5 d-grid">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="uil-bolt me-1"></i>Generate Otomatis
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Buat kode referral manual / fleksibel --}}
                    <form method="POST" action="{{ route('referrals.store') }}">
                        @csrf
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label for="ownerNameInput" class="form-label font-size-13 fw-semibold">Nama Customer <span class="text-danger">*</span></label>
                                <input type="text"
                                       id="ownerNameInput"
                                       name="owner_name"
                                       class="form-control form-control-sm"
                                       value="{{ old('owner_name') }}"
                                       placeholder="Nama pemilik kode"
                                       required>
                            </div>
                            <div class="col-sm-6">
                                <label for="ownerPhoneInput" class="form-label font-size-13 fw-semibold">No. WhatsApp (Opsional)</label>
                                <input type="text"
                                       id="ownerPhoneInput"
                                       name="owner_phone"
                                       class="form-control form-control-sm"
                                       value="{{ old('owner_phone') }}"
                                       placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="col-sm-6">
                                <label for="customCodeInput" class="form-label font-size-13 fw-semibold">Kode Referral (Opsional)</label>
                                <input type="text"
                                       id="customCodeInput"
                                       name="code"
                                       class="form-control form-control-sm text-uppercase"
                                       value="{{ old('code') }}"
                                       maxlength="40"
                                       placeholder="Kosongkan = otomatis">
                            </div>
                            <div class="col-sm-6">
                                <label for="bonusSelectInput" class="form-label font-size-13 fw-semibold">Pilihan Bonus</label>
                                <select id="bonusSelectInput" name="referral_bonus_id" class="form-select form-select-sm">
                                    <option value="">Bebas Pilih Pelanggan (Fleksibel)</option>
                                    @foreach($activeBonuses as $b)
                                        <option value="{{ $b->id }}" {{ (string) old('referral_bonus_id') === (string) $b->id ? 'selected' : '' }}>
                                            {{ $b->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-7">
                                <label for="customBonusInput" class="form-label font-size-13">Bonus Kustom Lainnya (Opsional)</label>
                                <input type="text"
                                       id="customBonusInput"
                                       name="custom_bonus_label"
                                       class="form-control form-control-sm"
                                       value="{{ old('custom_bonus_label') }}"
                                       maxlength="255"
                                       placeholder="Misal: Gratis 1 Background Tema Pastel">
                            </div>
                            <div class="col-sm-5">
                                <label for="expiresAtInput" class="form-label font-size-13">Batas Waktu (Opsional)</label>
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

        {{-- CARD 2: KELOLA PILIHAN BONUS REFERRAL --}}
        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-body d-flex flex-column">
                    <h4 class="card-title mb-3">
                        <i class="uil-gift text-warning me-1"></i>Pilihan Bonus Referral ({{ $bonuses->count() }})
                    </h4>

                    <form method="POST" action="{{ route('referrals.bonuses.store') }}" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-sm-5">
                            <label class="form-label font-size-12 fw-semibold mb-1">Nama Bonus <span class="text-danger">*</span></label>
                            <input type="text"
                                   name="name"
                                   class="form-control form-control-sm"
                                   maxlength="150"
                                   placeholder="Misal: Gratis Tambah Background"
                                   required>
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label font-size-12 mb-1">Keterangan (Opsional)</label>
                            <input type="text"
                                   name="description"
                                   class="form-control form-control-sm"
                                   maxlength="255"
                                   placeholder="Detail singkat bonus">
                        </div>
                        <div class="col-sm-2 d-grid">
                            <button type="submit" class="btn btn-sm btn-warning text-nowrap">
                                <i class="uil-plus"></i> Tambah
                            </button>
                        </div>
                    </form>

                    @if($bonuses->isEmpty())
                        <div class="text-center text-muted my-auto py-4 font-size-13">
                            Belum ada pilihan bonus. Tambahkan pilihan bonus di atas.
                        </div>
                    @else
                        <div class="table-responsive" style="max-height: 290px; overflow-y: auto;">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Bonus</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bonuses as $bonus)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold font-size-13">{{ $bonus->name }}</div>
                                                @if($bonus->description)
                                                    <div class="text-muted font-size-11">{{ $bonus->description }}</div>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($bonus->is_active)
                                                    <span class="badge bg-soft-success text-success">Aktif</span>
                                                @else
                                                    <span class="badge bg-soft-secondary text-secondary">Nonaktif</span>
                                                @endif
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <form method="POST" action="{{ route('referrals.bonuses.toggle', $bonus->id) }}" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-secondary py-0 px-2"
                                                            title="{{ $bonus->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                        <i class="{{ $bonus->is_active ? 'uil-eye-slash' : 'uil-eye' }}"></i>
                                                    </button>
                                                </form>
                                                <form method="POST"
                                                      action="{{ route('referrals.bonuses.destroy', $bonus->id) }}"
                                                      class="d-inline"
                                                      onsubmit="return confirm('Hapus pilihan bonus ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus Bonus">
                                                        <i class="uil-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- TABEL DAFTAR KODE REFERRAL --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h4 class="card-title mb-0">Daftar Kode Referral</h4>
                        <form method="GET" action="{{ route('referrals.index') }}" class="d-flex flex-wrap gap-2">
                            <input type="search"
                                   name="search"
                                   value="{{ request('search') }}"
                                   class="form-control form-control-sm"
                                   style="width: 220px;"
                                   placeholder="Cari kode / nama / HP">
                            <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                <option value="available" {{ $statusFilter === 'available' ? 'selected' : '' }}>Tersedia</option>
                                <option value="used" {{ $statusFilter === 'used' ? 'selected' : '' }}>Sudah Dipakai</option>
                                <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="uil-search"></i></button>
                            @if(request()->filled('search') || $statusFilter !== '')
                                <a href="{{ route('referrals.index') }}" class="btn btn-sm btn-light">Reset</a>
                            @endif
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode Referral</th>
                                    <th>Pemilik (Customer)</th>
                                    <th>Bonus</th>
                                    <th>Masa Berlaku</th>
                                    <th>Status &amp; Pemakaian</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($referralCodes as $ref)
                                    @php
                                        $waShareUrl = $referralService->buildWhatsappShareUrl($ref);
                                    @endphp
                                    <tr>
                                        <td class="text-nowrap">
                                            <span class="badge bg-soft-primary text-primary font-size-13 px-2 py-1 font-monospace">{{ $ref->code }}</span>
                                            <button type="button"
                                                    class="btn btn-sm btn-link text-muted p-0 ms-1"
                                                    onclick="copyReferralCode('{{ $ref->code }}', this)"
                                                    title="Salin Kode">
                                                <i class="uil-copy"></i>
                                            </button>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $ref->owner_name ?: '-' }}</div>
                                            <div class="text-muted font-size-12">{{ $ref->owner_phone ?: '-' }}</div>
                                        </td>
                                        <td>
                                            <span class="font-size-13">{{ $ref->display_bonus_label }}</span>
                                        </td>
                                        <td class="font-size-12 text-nowrap">
                                            @if($ref->expires_at)
                                                {{ $ref->expires_at->format('d M Y') }}
                                            @else
                                                <span class="text-success">Tanpa Batas Waktu</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($ref->is_used)
                                                <span class="badge bg-info">Sudah Dipakai</span>
                                                @if($ref->used_channel)
                                                    <span class="badge bg-soft-secondary text-secondary ms-1">{{ ucfirst($ref->used_channel) }}</span>
                                                @endif
                                                <div class="text-muted font-size-11 mt-1">
                                                    Oleh: {{ $ref->used_by_name ?: '-' }}
                                                    @if($ref->used_at)
                                                        &middot; {{ $ref->used_at->format('d M Y H:i') }}
                                                    @endif
                                                </div>
                                            @elseif(!$ref->is_active)
                                                <span class="badge bg-secondary">Nonaktif</span>
                                            @elseif($ref->isExpired())
                                                <span class="badge bg-danger">Kadaluarsa</span>
                                            @else
                                                <span class="badge bg-success">Tersedia (1x Pakai)</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            @if(!$ref->is_used && $ref->is_active && $waShareUrl)
                                                <a href="{{ $waShareUrl }}"
                                                   target="_blank"
                                                   rel="noopener"
                                                   class="btn btn-sm btn-outline-success py-0 px-2"
                                                   title="Bagikan Kode ke WhatsApp Customer">
                                                    <i class="uil uil-whatsapp"></i>
                                                </a>
                                            @endif
                                            @if(!$ref->is_used)
                                                <form method="POST" action="{{ route('referrals.toggle', $ref->id) }}" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-secondary py-0 px-2"
                                                            title="{{ $ref->is_active ? 'Nonaktifkan Kode' : 'Aktifkan Kode' }}">
                                                        <i class="{{ $ref->is_active ? 'uil-pause' : 'uil-play' }}"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            <form method="POST"
                                                  action="{{ route('referrals.destroy', $ref->id) }}"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Hapus kode referral {{ $ref->code }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus Kode">
                                                    <i class="uil-trash-alt"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-5">
                                            <i class="uil-ticket font-size-24 d-block mb-2"></i>
                                            Belum ada kode referral. Klik <strong>Generate Otomatis</strong> di atas untuk membuat kode dari riwayat transaksi.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $referralCodes->links('pagination::bootstrap-5') }}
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
</script>
@endsection
