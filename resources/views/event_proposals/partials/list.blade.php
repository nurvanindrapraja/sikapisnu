@if($proposals->isEmpty())
    <div class="text-center py-5 px-3">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success mb-3" style="width: 64px; height: 64px;">
            <i class="bi bi-lightbulb fs-2"></i>
        </div>
        <h6 class="fw-bold text-dark mb-1">Belum Ada Usulan Kegiatan</h6>
        <p class="text-muted small mb-3">
            Silakan ajukan gagasan atau rencana kegiatan ISNU melalui tombol <strong>Ajukan Usulan Kegiatan</strong> di atas.
        </p>
    </div>
@else
    {{-- Desktop Table View --}}
    <div class="table-responsive d-none d-lg-block">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th class="ps-4" style="width: 48px;">No</th>
                    <th>Usulan Kegiatan &amp; Rencana</th>
                    <th style="width: 220px;">Seksi / Bidang Pengampu</th>
                    <th style="width: 230px;">Identitas Pengusul</th>
                    <th style="width: 170px;">Status</th>
                    <th class="text-end pe-4" style="width: 220px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($proposals as $idx => $proposal)
                    @php
                        $rowNo = ($proposals->firstItem() ?? 1) + $idx;
                        $canEditThis = $proposal->isPending() && ((int) $proposal->user_id === (int) auth()->id() || $canApprove);
                        $canDeleteThis = auth()->user()->canDeleteEventProposal($proposal);
                    @endphp
                    <tr>
                        <td class="ps-4 text-muted fw-semibold">{{ $rowNo }}</td>
                        <td>
                            <div class="fw-bold text-dark mb-1">{{ $proposal->title }}</div>
                            <div class="small text-secondary mb-1">
                                <strong>Tujuan:</strong> {{ \Illuminate\Support\Str::limit($proposal->objective, 110) }}
                            </div>
                            <div class="small text-muted d-flex flex-wrap align-items-center gap-2">
                                <span>
                                    <i class="bi bi-calendar-event text-success me-1"></i>
                                    @if($proposal->planned_date)
                                        <strong>{{ $proposal->planned_date->translatedFormat('d M Y') }}</strong> &bull;
                                    @endif
                                    {{ $proposal->planned_schedule }}
                                </span>
                                @if($proposal->planned_location)
                                    <span>
                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $proposal->planned_location }}
                                    </span>
                                @endif
                            </div>
                            @if($proposal->collaborating_parties)
                                <div class="small text-muted mt-1">
                                    <i class="bi bi-people-fill text-primary me-1"></i>
                                    <strong>Mitra / Kerjasama:</strong> {{ \Illuminate\Support\Str::limit($proposal->collaborating_parties, 90) }}
                                </div>
                            @endif
                            <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                <i class="bi bi-clock me-1"></i> Diajukan {{ $proposal->created_at->translatedFormat('d M Y, H:i') }} WIB
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-success-subtle text-success border border-success-subtle text-wrap text-start lh-sm px-2 py-1 fw-semibold">
                                <i class="bi bi-diagram-2 me-1"></i>{{ $proposal->owner_label }}
                            </span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark small">{{ $proposal->proposer_name }}</div>
                            <div class="text-muted" style="font-size: 0.76rem;">{{ $proposal->proposer_status }}</div>
                            @if($proposal->proposer_member_number)
                                <div class="font-monospace text-success" style="font-size: 0.72rem;">{{ $proposal->proposer_member_number }}</div>
                            @endif
                            @if($proposal->proposer_origin)
                                <div class="text-muted" style="font-size: 0.73rem;">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $proposal->proposer_origin }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $proposal->status_badge_class }} rounded-pill px-2.5 py-1 fw-semibold">
                                {{ $proposal->status_label }}
                            </span>
                            @if($proposal->isApproved() && $proposal->event_id && auth()->user()->isAdmin())
                                <div class="mt-1">
                                    <a href="{{ route('admin.events.show', $proposal->event_id) }}" class="small fw-semibold text-success text-decoration-none">
                                        <i class="bi bi-box-arrow-up-right me-1"></i>Lihat Kegiatan Resmi
                                    </a>
                                </div>
                            @elseif($proposal->isRejected() && $proposal->review_notes)
                                <div class="small text-danger mt-1" style="font-size: 0.75rem;">
                                    {{ \Illuminate\Support\Str::limit($proposal->review_notes, 65) }}
                                </div>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary btn-proposal-icon btn-view-proposal"
                                        data-id="{{ $proposal->id }}"
                                        title="Lihat Detail Usulan"
                                        aria-label="Lihat Detail Usulan">
                                    <i class="bi bi-eye"></i>
                                </button>

                                @if($canApprove && $proposal->isPending())
                                    <button type="button"
                                            class="btn btn-sm btn-success btn-proposal-icon btn-approve-proposal"
                                            data-id="{{ $proposal->id }}"
                                            title="Setujui & Jadikan Kegiatan Resmi ISNU"
                                            aria-label="Jadikan Kegiatan Resmi">
                                        <i class="bi bi-check2-circle"></i>
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger btn-proposal-icon btn-reject-proposal"
                                            data-id="{{ $proposal->id }}"
                                            data-title="{{ $proposal->title }}"
                                            title="Tolak Usulan"
                                            aria-label="Tolak Usulan">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                @endif

                                @if($canEditThis)
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary btn-proposal-icon btn-edit-proposal"
                                            data-id="{{ $proposal->id }}"
                                            title="Ubah Usulan"
                                            aria-label="Ubah Usulan">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                @endif

                                @if($canDeleteThis)
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger btn-proposal-icon btn-delete-proposal"
                                            data-id="{{ $proposal->id }}"
                                            data-title="{{ $proposal->title }}"
                                            title="Hapus Usulan"
                                            aria-label="Hapus Usulan">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Mobile / Tablet Card View --}}
    <div class="d-lg-none p-3">
        <div class="d-flex flex-column gap-3">
            @foreach($proposals as $proposal)
                @php
                    $canEditThis = $proposal->isPending() && ((int) $proposal->user_id === (int) auth()->id() || $canApprove);
                    $canDeleteThis = auth()->user()->canDeleteEventProposal($proposal);
                @endphp
                <div class="card border rounded-4 shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge {{ $proposal->status_badge_class }} rounded-pill px-2.5 py-1 fw-semibold">
                                {{ $proposal->status_label }}
                            </span>
                            <small class="text-muted">{{ $proposal->created_at->translatedFormat('d M Y') }}</small>
                        </div>

                        <h6 class="fw-bold text-dark mb-1">{{ $proposal->title }}</h6>
                        <div class="mb-2">
                            <span class="badge bg-success-subtle text-success border border-success-subtle text-wrap text-start lh-sm">
                                <i class="bi bi-diagram-2 me-1"></i>{{ $proposal->owner_label }}
                            </span>
                        </div>

                        <p class="small text-secondary mb-2">
                            <strong>Tujuan:</strong> {{ \Illuminate\Support\Str::limit($proposal->objective, 130) }}
                        </p>

                        <div class="bg-light rounded-3 p-2.5 mb-2 small">
                            <div class="mb-1">
                                <i class="bi bi-calendar-event text-success me-1"></i>
                                <strong>Rencana:</strong>
                                @if($proposal->planned_date)
                                    {{ $proposal->planned_date->translatedFormat('d M Y') }} &bull;
                                @endif
                                {{ $proposal->planned_schedule }}
                            </div>
                            @if($proposal->planned_location)
                                <div class="mb-1">
                                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                    <strong>Tempat:</strong> {{ $proposal->planned_location }}
                                </div>
                            @endif
                            @if($proposal->collaborating_parties)
                                <div class="mb-1">
                                    <i class="bi bi-people-fill text-primary me-1"></i>
                                    <strong>Kerjasama:</strong> {{ \Illuminate\Support\Str::limit($proposal->collaborating_parties, 90) }}
                                </div>
                            @endif
                            <div class="text-muted">
                                <i class="bi bi-person-badge text-success me-1"></i>
                                <strong>Pengusul:</strong> {{ $proposal->proposer_name }}
                                <span class="d-block ps-3" style="font-size: 0.76rem;">
                                    {{ $proposal->proposer_status }}
                                    @if($proposal->proposer_origin) &bull; {{ $proposal->proposer_origin }} @endif
                                </span>
                            </div>
                        </div>

                        @if($proposal->isApproved() && $proposal->event_id && auth()->user()->isAdmin())
                            <div class="mb-2">
                                <a href="{{ route('admin.events.show', $proposal->event_id) }}" class="btn btn-sm btn-outline-success w-100 rounded-pill fw-semibold">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Kegiatan Resmi ISNU
                                </a>
                            </div>
                        @elseif($proposal->isRejected() && $proposal->review_notes)
                            <div class="alert alert-danger py-1.5 px-2.5 small mb-2 rounded-3">
                                <strong>Catatan:</strong> {{ $proposal->review_notes }}
                            </div>
                        @endif

                        <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 pt-3 border-top">
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary btn-proposal-icon btn-view-proposal"
                                    data-id="{{ $proposal->id }}"
                                    title="Lihat Detail Usulan"
                                    aria-label="Lihat Detail Usulan">
                                <i class="bi bi-eye"></i>
                            </button>

                            @if($canApprove && $proposal->isPending())
                                <button type="button"
                                        class="btn btn-sm btn-success btn-proposal-icon btn-approve-proposal"
                                        data-id="{{ $proposal->id }}"
                                        title="Setujui & Jadikan Kegiatan Resmi ISNU"
                                        aria-label="Jadikan Kegiatan Resmi">
                                    <i class="bi bi-check2-circle"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger btn-proposal-icon btn-reject-proposal"
                                        data-id="{{ $proposal->id }}"
                                        data-title="{{ $proposal->title }}"
                                        title="Tolak Usulan"
                                        aria-label="Tolak Usulan">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            @endif

                            @if($canEditThis)
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-proposal-icon btn-edit-proposal"
                                        data-id="{{ $proposal->id }}"
                                        title="Ubah Usulan"
                                        aria-label="Ubah Usulan">
                                    <i class="bi bi-pencil"></i>
                                </button>
                            @endif

                            @if($canDeleteThis)
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger btn-proposal-icon btn-delete-proposal"
                                        data-id="{{ $proposal->id }}"
                                        data-title="{{ $proposal->title }}"
                                        title="Hapus Usulan"
                                        aria-label="Hapus Usulan">
                                    <i class="bi bi-trash"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if($proposals->hasPages())
        <div class="p-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
            <div class="small text-muted">
                Menampilkan {{ $proposals->firstItem() }}–{{ $proposals->lastItem() }} dari {{ $proposals->total() }} usulan kegiatan
            </div>
            <div class="proposal-pagination">
                {{ $proposals->links() }}
            </div>
        </div>
    @endif
@endif
