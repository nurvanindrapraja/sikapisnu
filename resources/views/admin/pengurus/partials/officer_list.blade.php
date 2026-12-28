<!-- Desktop Table View (md and above) -->
<div class="table-responsive d-none d-md-block">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>No</th>
                <th>Nama Pengurus</th>
                <th>Jabatan</th>
                <th>Tingkat & Periode</th>
                <th>PAC / Wilayah</th>
                @if(!auth()->user()->isRestrictedOfficer())
                    @if(auth()->user()->canDownloadMemberCardAndCv())
                        <th>Kartu Digital</th>
                    @endif
                    <th class="text-end">Aksi</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($officers as $index => $o)
                @php $pos = $o->activePosition; @endphp
                <tr>
                    <td>{{ $officers->firstItem() + $index }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $o->photo_url }}" alt="" class="rounded-circle object-fit-cover border border-warning" style="width: 40px; height: 40px;">
                            <div>
                                <strong class="d-block text-dark">{{ $o->full_name }}</strong>
                                <small class="text-muted">{{ $o->member_number }}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <strong class="text-success">{{ $pos ? $pos->position_title : 'Pengurus' }}</strong>
                        @if($pos && $pos->section)
                            <small class="d-block text-muted mt-0.5"><i class="bi bi-diagram-2 me-1"></i> {{ $pos->section->name }}</small>
                        @endif
                        @if($o->workgroups->isNotEmpty())
                            <div class="mt-1 d-flex flex-wrap gap-1">
                                @foreach($o->workgroups as $wg)
                                    <span class="badge bg-info-subtle text-info border border-info-subtle small px-1.5 py-0.5 rounded-pill" title="Peran: {{ $wg->pivot->role ?? 'Anggota' }}">
                                        <i class="bi bi-person-workspace me-1"></i> {{ $wg->name }} ({{ $wg->pivot->role ?? 'Anggota' }})
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-dark me-1">{{ $pos ? $pos->level : 'PC ISNU' }}</span>
                        <small class="text-muted">{{ $pos ? $pos->period : '-' }}</small>
                    </td>
                    <td>
                        @if($pos && in_array($pos->level, ['PAC ISNU', 'PAC', 'Kecamatan'], true) && $pos->pac)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                {{ $pos->pac->display_name }}
                            </span>
                        @else
                            <span class="text-muted">PC ISNU Kota Surabaya</span>
                        @endif
                    </td>
                    @if(!auth()->user()->isRestrictedOfficer())
                        @if(auth()->user()->canDownloadMemberCardAndCv())
                            <td>
                                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold px-2.5 py-1 rounded-pill shadow-sm" title="Download Kartu Pengurus (PNG/PDF)" onclick="openCardDownloadModal('{{ route('admin.anggota.card.download', $o->id) }}', '{{ addslashes($o->full_name) }}', '{{ $o->member_number ?? '' }}')">
                                    <i class="bi bi-person-vcard-fill me-1"></i> KARTU PENGURUS
                                </button>
                            </td>
                        @endif
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex align-items-center gap-2">
                                <a href="{{ route('admin.anggota.show', $o->id) }}"
                                   class="btn btn-sm btn-outline-success rounded-pill px-xl-3 text-nowrap btn-tablet-icon"
                                   title="{{ auth()->user()->canManageMembersAndOfficers() ? 'Detail & Kelola' : 'Detail' }}"
                                   aria-label="{{ auth()->user()->canManageMembersAndOfficers() ? 'Detail & Kelola' : 'Detail' }}">
                                    <i class="bi bi-eye me-xl-1"></i>
                                    <span class="d-none d-xl-inline">{{ auth()->user()->canManageMembersAndOfficers() ? 'Detail & Kelola' : 'Detail' }}</span>
                                </a>
                                @if(auth()->user()->canManageMembersAndOfficers())
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger rounded-pill px-xl-3 text-nowrap btn-tablet-icon"
                                            title="Batalkan Pengurus"
                                            aria-label="Batalkan Pengurus"
                                            onclick="openDemoteModal('{{ route('admin.pengurus.demote', $o->id) }}', '{{ addslashes($o->full_name) }}')">
                                        <i class="bi bi-x-circle me-xl-1"></i>
                                        <span class="d-none d-xl-inline">Batalkan</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ auth()->user()->isRestrictedOfficer() ? 5 : (auth()->user()->canDownloadMemberCardAndCv() ? 7 : 6) }}" class="text-center py-4 text-muted">Belum ada data pengurus yang sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Mobile Card View (sm and below) -->
<div class="d-block d-md-none space-y-3">
    @forelse($officers as $o)
        @php $pos = $o->activePosition; @endphp
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3 bg-white position-relative">
            <!-- Badge Status / Jabatan di Pojok Kanan Atas -->
            <span class="badge position-absolute top-0 end-0 m-3 bg-warning text-dark px-2.5 py-1.5 small fw-bold text-wrap" style="max-width: 130px; z-index: 1;">
                {{ $pos ? $pos->position_title : 'Pengurus' }}
            </span>

            <div class="d-flex align-items-start gap-3 mb-3" style="padding-right: 120px;">
                <img src="{{ $o->photo_url }}" alt="" class="rounded-circle object-fit-cover border border-2 border-warning flex-shrink-0" style="width: 48px; height: 48px; min-width: 48px; min-height: 48px; border-radius: 50%;">
                <div class="flex-grow-1 min-w-0" style="word-break: break-word; overflow-wrap: break-word;">
                    <h6 class="fw-bold text-dark mb-1 text-wrap text-break lh-sm">{{ $o->full_name }}</h6>
                    <small class="text-muted d-block text-wrap text-break">{{ $o->member_number }}</small>
                </div>
            </div>
            @if($pos && $pos->section)
                <div class="mb-2 text-secondary small">
                    <i class="bi bi-diagram-2 me-1"></i> Seksi: <strong>{{ $pos->section->name }}</strong>
                </div>
            @endif
            @if($o->workgroups->isNotEmpty())
                <div class="mb-2 text-info small">
                    <i class="bi bi-person-workspace me-1"></i> Pokja:
                    @foreach($o->workgroups as $wg)
                        <span class="badge bg-info-subtle text-info border border-info-subtle px-1.5 py-0.5 rounded-pill me-1 mb-1">
                            {{ $wg->name }} ({{ $wg->pivot->role ?? 'Anggota' }})
                        </span>
                    @endforeach
                </div>
            @endif

            <div class="bg-light p-2.5 rounded-3 mb-3 small">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Tingkat:</span>
                    <span class="badge bg-dark">{{ $pos ? $pos->level : 'PC ISNU' }}</span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Periode:</span>
                    <span class="fw-semibold text-dark">{{ $pos ? $pos->period : '-' }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Wilayah / PAC:</span>
                    <span class="fw-semibold text-success ms-2 text-end text-break">
                        @if($pos && in_array($pos->level, ['PAC ISNU', 'PAC', 'Kecamatan'], true) && $pos->pac)
                            {{ $pos->pac->display_name }}
                        @else
                            PC ISNU Kota Surabaya
                        @endif
                    </span>
                </div>
            </div>

            @if(!auth()->user()->isRestrictedOfficer())
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.anggota.show', $o->id) }}" class="btn btn-sm btn-outline-success flex-grow-1 rounded-pill fw-bold">
                        <i class="bi bi-eye me-1"></i> {{ auth()->user()->canManageMembersAndOfficers() ? 'Detail & Kelola' : 'Detail' }}
                    </a>
                    @if(auth()->user()->canManageMembersAndOfficers())
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold" onclick="openDemoteModal('{{ route('admin.pengurus.demote', $o->id) }}', '{{ addslashes($o->full_name) }}')">
                            <i class="bi bi-x-circle me-1"></i> Batalkan
                        </button>
                    @endif
                </div>
            @endif
        </div>
    @empty
        <div class="text-center py-4 text-muted bg-light rounded-4">
            <i class="bi bi-award display-5 d-block mb-2 text-secondary"></i>
            Belum ada data pengurus yang sesuai filter.
        </div>
    @endforelse
</div>

<!-- Pagination Footer -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-4 pt-2 border-top">
    <div class="text-muted small text-center text-md-start">
        Menampilkan <strong>{{ $officers->firstItem() ?? 0 }}</strong> sampai <strong>{{ $officers->lastItem() ?? 0 }}</strong> dari total <strong>{{ $officers->total() }}</strong> pengurus
    </div>
    <div>
        {{ $officers->links() }}
    </div>
</div>
