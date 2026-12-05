@php
    $currentSort = $rsvpSort ?? 'confirmed_at';
    $currentDir = $rsvpDir ?? 'desc';
    $syncedMap = $syncedRsvpIds ?? [];
    $allowSync = $canManageEvent ?? auth()->user()->canManageEvent($event);
    $sortColumns = [
        'name' => 'Nama Peserta',
        'attendance_status' => 'Status Konfirmasi',
        'phone' => 'No. WhatsApp / HP',
        'institution_or_pac' => 'Institusi / PAC',
        'notes' => 'Catatan',
        'confirmed_at' => 'Waktu Konfirmasi',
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
                            'rsvp_search' => ($rsvpSearch ?? '') !== '' ? $rsvpSearch : null,
                            'rsvp_sort' => $colKey,
                            'rsvp_dir' => $nextDir,
                        ]));
                    @endphp
                    <th>
                        <a href="{{ $sortUrl }}"
                           class="sortable-col text-decoration-none d-inline-flex align-items-center gap-1 {{ $isActive ? 'text-primary fw-bold' : 'text-dark' }}"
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
                <th>Status Presensi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rsvps as $index => $r)
                @php $isSynced = ! empty($syncedMap[$r->id]); @endphp
                <tr>
                    <td>{{ $rsvps->firstItem() + $index }}</td>
                    <td>
                        <strong class="d-block text-dark">{{ $r->name }}</strong>
                        @if($r->member)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill mt-1">Anggota SIKAP</span>
                        @else
                            <span class="badge bg-light text-secondary border px-2 py-1 rounded-pill mt-1">Tamu / Umum</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $r->status_badge_class }} rounded-pill px-3 py-1">
                            {{ $r->status_label }}
                        </span>
                    </td>
                    <td>{{ $r->phone ?: '-' }}</td>
                    <td><span class="fw-semibold text-dark">{{ $r->institution_or_pac ?: '-' }}</span></td>
                    <td><small class="text-secondary">{{ $r->notes ?: '-' }}</small></td>
                    <td>
                        <strong class="d-block text-dark">{{ $r->confirmed_at->translatedFormat('d M Y') }}</strong>
                        <small class="text-muted"><i class="bi bi-clock me-1"></i> {{ $r->confirmed_at->format('H:i') }} WIB</small>
                    </td>
                    <td>
                        @if($isSynced)
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                <i class="bi bi-check-circle-fill me-1"></i> Sudah Presensi
                            </span>
                        @elseif($allowSync)
                            <button type="button"
                                    class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold text-nowrap btn-confirm-sync-presence"
                                    data-sync-url="{{ route('admin.events.rsvps.sync_single_presence', [$event->id, $r->id]) }}"
                                    data-sync-title="Konfirmasi Masukkan ke Presensi"
                                    data-sync-target="peserta {{ $r->name }}"
                                    data-sync-note="Peserta ini akan tercatat pada Daftar Presensi dan otomatis diterbitkan nomor sertifikatnya agar dapat mengunduh sertifikat PDF."
                                    title="Masukkan peserta ini ke Daftar Presensi agar dapat mengunduh sertifikat">
                                <i class="bi bi-person-plus-fill me-1"></i> Masuk Presensi
                            </button>
                        @else
                            <span class="badge bg-light text-secondary border rounded-pill px-3 py-1">Belum Presensi</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center py-4 text-muted">
                        <i class="bi bi-calendar2-x fs-2 d-block mb-2 text-secondary"></i>
                        @if(($rsvpSearch ?? '') !== '')
                            Tidak ditemukan peserta konfirmasi kehadiran dengan nama atau no. HP "<strong>{{ $rsvpSearch }}</strong>".
                        @else
                            Belum ada peserta yang mengisi konfirmasi kehadiran (RSVP).
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Mobile Card View (< 768px) -->
<div class="d-md-none p-3 d-flex flex-column gap-3">
    @forelse($rsvps as $r)
        @php $isSynced = ! empty($syncedMap[$r->id]); @endphp
        <div class="card border rounded-4 shadow-sm bg-white">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="min-w-0">
                        <h6 class="fw-bold text-dark mb-1 text-break">{{ $r->name }}</h6>
                        @if($r->member)
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small">Anggota SIKAP</span>
                        @else
                            <span class="badge bg-light text-secondary border rounded-pill small">Tamu / Umum</span>
                        @endif
                    </div>
                    <span class="badge {{ $r->status_badge_class }} rounded-pill flex-shrink-0">
                        {{ $r->status_label }}
                    </span>
                </div>
                <div class="bg-light rounded-3 p-3 small mb-2">
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <span class="text-muted">Institusi / PAC:</span>
                        <span class="fw-semibold text-dark text-end">{{ $r->institution_or_pac ?: '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <span class="text-muted">No. HP / WA:</span>
                        <span class="text-dark text-end">{{ $r->phone ?: '-' }}</span>
                    </div>
                    @if($r->notes)
                        <div class="d-flex justify-content-between gap-2 mb-1">
                            <span class="text-muted">Catatan:</span>
                            <span class="text-secondary text-end">{{ $r->notes }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between gap-2">
                        <span class="text-muted">Waktu Konfirmasi:</span>
                        <span class="fw-semibold text-dark text-end">{{ $r->confirmed_at->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>
                </div>
                @if($isSynced)
                    <div class="text-center small text-success fw-semibold bg-success-subtle rounded-pill py-1 px-3 border border-success-subtle">
                        <i class="bi bi-check-circle-fill me-1"></i> Sudah Tercatat di Presensi
                    </div>
                @elseif($allowSync)
                    <button type="button"
                            class="btn btn-sm btn-outline-success rounded-pill w-100 fw-semibold btn-confirm-sync-presence"
                            data-sync-url="{{ route('admin.events.rsvps.sync_single_presence', [$event->id, $r->id]) }}"
                            data-sync-title="Konfirmasi Masukkan ke Presensi"
                            data-sync-target="peserta {{ $r->name }}"
                            data-sync-note="Peserta ini akan tercatat pada Daftar Presensi dan otomatis diterbitkan nomor sertifikatnya agar dapat mengunduh sertifikat PDF.">
                        <i class="bi bi-person-plus-fill me-1"></i> Masukkan ke Presensi
                    </button>
                @endif
            </div>
        </div>
    @empty
        <div class="text-center py-4 text-muted bg-light rounded-4">
            <i class="bi bi-calendar2-x fs-2 d-block mb-2 text-secondary"></i>
            @if(($rsvpSearch ?? '') !== '')
                Tidak ditemukan peserta konfirmasi kehadiran dengan nama atau no. HP "<strong>{{ $rsvpSearch }}</strong>".
            @else
                Belum ada peserta yang mengisi konfirmasi kehadiran (RSVP).
            @endif
        </div>
    @endforelse
</div>

<div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 px-3 pb-3">
    <div class="small text-muted">
        Menampilkan {{ $rsvps->firstItem() ?? 0 }} - {{ $rsvps->lastItem() ?? 0 }} dari total {{ $rsvps->total() }} Konfirmasi Kehadiran
    </div>
    <div>
        {{ $rsvps->links() }}
    </div>
</div>
