@php
    $currentSort = $presenceSort ?? 'attended_at';
    $currentDir = $presenceDir ?? 'desc';
    $sortColumns = [
        'name' => 'Nama Peserta',
        'nik_or_member_number' => 'NIK / No. Anggota',
        'phone' => 'No. WhatsApp / HP',
        'institution_or_pac' => 'Institusi / PAC',
        'attended_at' => 'Waktu Presensi',
        'certificate_number' => 'Sertifikat (PDF)',
    ];
@endphp

<!-- Desktop Table View (>= 768px) -->
<div class="d-none d-md-block table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th style="width: 50px;">No</th>
                @foreach($sortColumns as $colKey => $colLabel)
                    @php
                        $isActive = $currentSort === $colKey;
                        $nextDir = ($isActive && $currentDir === 'asc') ? 'desc' : 'asc';
                        $sortUrl = route('admin.events.show', array_filter([
                            'id' => $event->id,
                            'presence_search' => ($presenceSearch ?? '') !== '' ? $presenceSearch : null,
                            'presence_sort' => $colKey,
                            'presence_dir' => $nextDir,
                        ]));
                    @endphp
                    <th>
                        <a href="{{ $sortUrl }}"
                           class="sortable-col text-decoration-none d-inline-flex align-items-center gap-1 {{ $isActive ? 'text-success fw-bold' : 'text-dark' }}"
                           data-sort="{{ $colKey }}"
                           data-dir="{{ $nextDir }}"
                           title="Urutkan berdasarkan {{ $colLabel }}">
                            <span>{{ $colLabel }}</span>
                            @if($isActive)
                                <i class="bi {{ $currentDir === 'asc' ? 'bi-sort-up' : 'bi-sort-down' }} small"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 small"></i>
                            @endif
                        </a>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($presences as $index => $p)
                <tr>
                    <td>{{ $presences->firstItem() + $index }}</td>
                    <td>
                        <strong class="d-block text-dark">{{ $p->name }}</strong>
                        @if($p->member)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill mt-1">Anggota SIKAP</span>
                        @else
                            <span class="badge bg-light text-secondary border px-2 py-1 rounded-pill mt-1">Tamu / Umum</span>
                        @endif
                    </td>
                    <td><code>{{ $p->nik_or_member_number ?: '-' }}</code></td>
                    <td>{{ $p->phone ?: '-' }}</td>
                    <td><span class="fw-semibold text-dark">{{ $p->institution_or_pac ?: '-' }}</span></td>
                    <td>
                        <strong class="d-block text-dark">{{ $p->attended_at->translatedFormat('d M Y') }}</strong>
                        <small class="text-muted"><i class="bi bi-clock me-1"></i> {{ $p->attended_at->format('H:i:s') }} WIB</small>
                    </td>
                    <td>
                        @if($p->certificate_number)
                            <code class="d-block small text-success mb-1">{{ $p->certificate_number }}</code>
                        @endif
                        @if($event->isCertificateDownloadable())
                            <button type="button"
                                    class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold btn-preview-participant-cert"
                                    data-preview-url="{{ route('admin.events.presences.certificate', [$event->id, $p->id, 'preview' => 1]) }}"
                                    data-download-url="{{ route('admin.events.presences.certificate', [$event->id, $p->id]) }}"
                                    data-participant-name="{{ $p->name }}"
                                    data-cert-number="{{ $p->certificate_number ?: '-' }}"
                                    title="Pratinjau & Unduh Sertifikat PDF">
                                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Unduh PDF
                            </button>
                        @elseif($event->certificate_enabled)
                            <span class="badge bg-light text-secondary border rounded-pill px-3 py-1 small" title="{{ $event->certificate_unavailable_message }}">
                                <i class="bi bi-lock-fill me-1"></i> Menunggu Acara Selesai
                            </span>
                        @else
                            <span class="text-muted small">Nonaktif</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary"></i>
                        @if(($presenceSearch ?? '') !== '')
                            Tidak ditemukan peserta hadir dengan nama atau no. HP "<strong>{{ $presenceSearch }}</strong>".
                        @else
                            Belum ada data presensi yang masuk.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Mobile Card View (< 768px) -->
<div class="d-md-none p-3 d-flex flex-column gap-3">
    @forelse($presences as $index => $p)
        <div class="card border rounded-4 shadow-sm bg-white">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="min-w-0">
                        <h6 class="fw-bold text-dark mb-0 text-break">{{ $p->name }}</h6>
                        <code class="small">{{ $p->nik_or_member_number ?: '-' }}</code>
                    </div>
                    @if($p->member)
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill flex-shrink-0">Anggota SIKAP</span>
                    @else
                        <span class="badge bg-light text-secondary border rounded-pill flex-shrink-0">Tamu / Umum</span>
                    @endif
                </div>
                <div class="bg-light rounded-3 p-3 small mb-3">
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <span class="text-muted">Institusi / PAC:</span>
                        <span class="fw-semibold text-dark text-end">{{ $p->institution_or_pac ?: '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <span class="text-muted">No. HP / WA:</span>
                        <span class="text-dark text-end">{{ $p->phone ?: '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <span class="text-muted">Waktu Hadir:</span>
                        <span class="fw-semibold text-dark text-end">{{ $p->attended_at->translatedFormat('d M Y') }}, {{ $p->attended_at->format('H:i:s') }} WIB</span>
                    </div>
                    @if($p->certificate_number)
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted">No. Sertifikat:</span>
                            <code class="text-success text-end">{{ $p->certificate_number }}</code>
                        </div>
                    @endif
                </div>
                @if($event->isCertificateDownloadable())
                    <button type="button"
                            class="btn btn-sm btn-outline-success rounded-pill w-100 fw-semibold btn-preview-participant-cert"
                            data-preview-url="{{ route('admin.events.presences.certificate', [$event->id, $p->id, 'preview' => 1]) }}"
                            data-download-url="{{ route('admin.events.presences.certificate', [$event->id, $p->id]) }}"
                            data-participant-name="{{ $p->name }}"
                            data-cert-number="{{ $p->certificate_number ?: '-' }}">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Unduh Sertifikat (PDF)
                    </button>
                @elseif($event->certificate_enabled)
                    <div class="text-center text-muted small bg-light rounded-pill py-2 px-3 border">
                        <i class="bi bi-lock-fill me-1"></i> Sertifikat tersedia setelah acara selesai
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="text-center py-5 text-muted bg-light rounded-4">
            <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary"></i>
            @if(($presenceSearch ?? '') !== '')
                Tidak ditemukan peserta hadir dengan nama atau no. HP "<strong>{{ $presenceSearch }}</strong>".
            @else
                Belum ada data presensi yang masuk.
            @endif
        </div>
    @endforelse
</div>

<div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 px-3 pb-3">
    <div class="small text-muted">
        Menampilkan {{ $presences->firstItem() ?? 0 }} - {{ $presences->lastItem() ?? 0 }} dari total {{ $presences->total() }} Peserta Presensi
    </div>
    <div>
        {{ $presences->links() }}
    </div>
</div>
