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
                        @if(!empty($hasFilter))
                            Tidak ada kode referral yang cocok dengan pencarian atau filter.
                        @else
                            Belum ada kode referral. Klik <strong>Generate Otomatis</strong> di atas untuk membuat kode dari riwayat transaksi.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($referralCodes->hasPages())
    <div class="mt-3">
        {{ $referralCodes->links('pagination::bootstrap-5') }}
    </div>
@endif
