@extends($isAdminArea ? 'layouts.admin' : 'layouts.member')

@section('title', 'Usulan Kegiatan ISNU')
@section('header_title', 'Usulan Kegiatan ISNU')

@section('styles')
<style>
    .proposal-stat-card {
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        background: #ffffff;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .proposal-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 104, 55, 0.08);
    }
    .proposer-identity-box {
        background: #f0fdf4;
        border: 1px dashed #86efac;
        border-radius: 0.85rem;
    }
    .btn-proposal-icon {
        width: 36px;
        height: 36px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .btn-proposal-icon i {
        font-size: 0.95rem;
        line-height: 1;
    }
    .tox-tinymce {
        border-radius: 0.75rem !important;
        border-color: #dee2e6 !important;
    }
    .tox-tinymce-aux {
        z-index: 1090 !important;
    }
    .proposal-description-html {
        color: #334155;
        line-height: 1.7;
    }
    .proposal-description-html p {
        margin-bottom: 0.65rem;
    }
    .proposal-description-html p:last-child {
        margin-bottom: 0;
    }
    .proposal-description-html ul,
    .proposal-description-html ol {
        padding-left: 1.35rem;
        margin-bottom: 0.65rem;
    }
    .proposal-description-html table {
        width: 100%;
        border-collapse: collapse;
        margin: 0.5rem 0 0.75rem;
        font-size: 0.85rem;
    }
    .proposal-description-html table th,
    .proposal-description-html table td {
        border: 1px solid #cbd5e1;
        padding: 0.4rem 0.6rem;
    }
    .proposal-description-html table th {
        background: #f1f5f9;
        font-weight: 700;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-0">
    {{-- Inline Toast Container Fallback (untuk Portal Member yang belum memiliki Alpine toast container) --}}
    @if(!$isAdminArea)
    <div id="memberProposalToastContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 99999; max-width: 380px; width: 100%; pointer-events: none;"></div>
    @endif

    {{-- Header Banner --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold">
                        <i class="bi bi-lightbulb-fill me-1"></i> Partisipasi Kader &amp; Pengurus
                    </span>
                    @if($canApprove)
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1 fw-semibold">
                            <i class="bi bi-patch-check-fill me-1"></i> Wewenang Persetujuan PC ISNU
                        </span>
                    @endif
                </div>
                <h4 class="fw-bold text-dark mb-1">Usulan Kegiatan ISNU</h4>
                <p class="text-muted small mb-0">
                    @if($canApprove)
                        Tinjau usulan kegiatan dari anggota dan pengurus ISNU terdaftar di SIKAP, lalu masukkan usulan terpilih sebagai Kegiatan Resmi ISNU.
                    @else
                        Ajukan gagasan kegiatan untuk PC ISNU Kota Surabaya. Identitas pengusul dicatat otomatis dan usulan akan ditinjau oleh Ketua atau Sekretaris PC ISNU.
                    @endif
                </p>
            </div>
            <div class="flex-shrink-0">
                <button type="button" class="btn btn-isnu-primary rounded-pill px-4 py-2 fw-bold shadow-sm" id="btnOpenCreateProposal">
                    <i class="bi bi-plus-circle-fill me-1"></i> Ajukan Usulan Kegiatan
                </button>
            </div>
        </div>
    </div>

    {{-- Statistik Ringkas --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="proposal-stat-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small text-muted fw-semibold">Total Usulan</span>
                    <i class="bi bi-collection text-primary fs-5"></i>
                </div>
                <div class="fs-3 fw-bold text-dark" id="statTotal">{{ $stats['total'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="proposal-stat-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small text-muted fw-semibold">Menunggu Tinjauan</span>
                    <i class="bi bi-hourglass-split text-warning fs-5"></i>
                </div>
                <div class="fs-3 fw-bold text-warning-emphasis" id="statMenunggu">{{ $stats['menunggu'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="proposal-stat-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small text-muted fw-semibold">Kegiatan Resmi</span>
                    <i class="bi bi-check-circle-fill text-success fs-5"></i>
                </div>
                <div class="fs-3 fw-bold text-success" id="statDisetujui">{{ $stats['disetujui'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="proposal-stat-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small text-muted fw-semibold">Ditolak</span>
                    <i class="bi bi-x-circle-fill text-danger fs-5"></i>
                </div>
                <div class="fs-3 fw-bold text-danger" id="statDitolak">{{ $stats['ditolak'] }}</div>
            </div>
        </div>
    </div>

    {{-- Filter & Daftar Usulan --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white border-bottom p-3 p-md-4">
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text"
                               id="filterSearch"
                               class="form-control border-start-0 bg-light"
                               placeholder="Cari judul, tujuan, bidang, atau nama pengusul..."
                               value="{{ $search }}">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select id="filterStatus" class="form-select bg-light">
                        <option value="">Semua Status</option>
                        <option value="menunggu" {{ $status === 'menunggu' ? 'selected' : '' }}>Menunggu Tinjauan</option>
                        <option value="disetujui" {{ $status === 'disetujui' ? 'selected' : '' }}>Disetujui (Kegiatan Resmi)</option>
                        <option value="ditolak" {{ $status === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>
                <div class="col-6 col-md-4">
                    <select id="filterOwner" class="form-select bg-light">
                        <option value="">Semua Seksi / Bidang Pengampu</option>
                        @if($pcSections->isNotEmpty())
                            <optgroup label="Seksi / Bidang PC ISNU">
                                @foreach($pcSections as $sec)
                                    <option value="section:{{ $sec->id }}" {{ $ownerFilter === 'section:'.$sec->id ? 'selected' : '' }}>
                                        {{ $sec->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($pcWorkgroups->isNotEmpty())
                            <optgroup label="Kelompok Kerja (Pokja) PC ISNU">
                                @foreach($pcWorkgroups as $wg)
                                    <option value="workgroup:{{ $wg->id }}" {{ $ownerFilter === 'workgroup:'.$wg->id ? 'selected' : '' }}>
                                        Pokja: {{ $wg->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        <option value="general" {{ $ownerFilter === 'general' ? 'selected' : '' }}>Umum / Lintas Bidang PC ISNU</option>
                    </select>
                </div>
            </div>

            {{-- Progress Bar Pencarian AJAX --}}
            <div id="proposalFilterProgress" class="progress mt-2 d-none" style="height: 4px;">
                <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 100%"></div>
            </div>
        </div>

        <div class="card-body p-0" id="proposalListContainer">
            @include('event_proposals.partials.list')
        </div>
    </div>
</div>

{{-- Modal 1: Form Tambah / Edit Usulan Kegiatan --}}
<div class="modal fade" id="modalProposalForm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form id="proposalForm" class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-success text-white border-0 rounded-top-4">
                <h5 class="modal-title fw-bold" id="modalProposalFormTitle">
                    <i class="bi bi-lightbulb-fill me-2"></i> Ajukan Usulan Kegiatan
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                    <input type="hidden" id="proposalFormId" value="">

                    {{-- Identitas Pengusul (Otomatis) --}}
                    <div class="proposer-identity-box p-3 mb-4">
                        <div class="d-flex align-items-center gap-2 mb-2 text-success fw-bold small">
                            <i class="bi bi-person-vcard-fill fs-6"></i>
                            <span>Identitas Pengusul (Dicatat Otomatis dari Akun SIKAP)</span>
                        </div>
                        <div class="row g-2 small">
                            <div class="col-md-6">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">Nama Pengusul</span>
                                <strong class="text-dark">{{ $proposerPreview['proposer_name'] }}</strong>
                            </div>
                            <div class="col-md-6">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">Status / Jabatan SIKAP</span>
                                <strong class="text-dark">{{ $proposerPreview['proposer_status'] }}</strong>
                            </div>
                            @if(!empty($proposerPreview['proposer_member_number']))
                            <div class="col-md-4">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">Nomor Anggota</span>
                                <span class="font-monospace fw-semibold text-success">{{ $proposerPreview['proposer_member_number'] }}</span>
                            </div>
                            @endif
                            <div class="col-md-4">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">No. HP / WA</span>
                                <span class="fw-semibold text-dark">{{ $proposerPreview['proposer_phone'] ?: '-' }}</span>
                            </div>
                            <div class="col-md-4">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">Asal Unit / PAC</span>
                                <span class="fw-semibold text-dark">{{ $proposerPreview['proposer_origin'] }}</span>
                            </div>
                        </div>
                    </div>

                    <div id="proposalFormErrors" class="alert alert-danger d-none rounded-3 small"></div>

                    <div class="mb-3">
                        <label for="inputTitle" class="form-label fw-semibold">Judul Kegiatan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="inputTitle" name="title" maxlength="255" placeholder="Contoh: Workshop Literasi Digital & AI untuk Pendidik NU" required>
                    </div>

                    <div class="mb-3">
                        <label for="inputOwnerKey" class="form-label fw-semibold">Kategori Seksi / Bidang Pengampu <span class="text-danger">*</span></label>
                        <select class="form-select" id="inputOwnerKey" name="owner_key" required>
                            <option value="">-- Pilih Seksi / Bidang Pengampu --</option>
                            @if($pcSections->isNotEmpty())
                                <optgroup label="Seksi / Bidang PC ISNU">
                                    @foreach($pcSections as $sec)
                                        <option value="section:{{ $sec->id }}">{{ $sec->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($pcWorkgroups->isNotEmpty())
                                <optgroup label="Kelompok Kerja (Pokja) PC ISNU">
                                    @foreach($pcWorkgroups as $wg)
                                        <option value="workgroup:{{ $wg->id }}">Pokja: {{ $wg->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            <option value="general">Umum / Lintas Bidang PC ISNU</option>
                        </select>
                    </div>

                    <div class="row g-3 mb-3 align-items-end">
                        <div class="col-lg-4">
                            <label for="inputPlannedDate" class="form-label fw-semibold">Target Tanggal Pelaksanaan <span class="text-muted fw-normal small">(Opsional)</span></label>
                            <input type="date" class="form-control" id="inputPlannedDate" name="planned_date">
                        </div>
                        <div class="col-lg-4">
                            <label for="inputPlannedSchedule" class="form-label fw-semibold">Rencana Waktu Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="inputPlannedSchedule" name="planned_schedule" maxlength="255" placeholder="Contoh: Sabtu pagi, 09.00–12.00 WIB" required>
                        </div>
                        <div class="col-lg-4">
                            <label for="inputPlannedLocation" class="form-label fw-semibold">Rencana Tempat Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="inputPlannedLocation" name="planned_location" maxlength="255" placeholder="Contoh: Aula PCNU Kota Surabaya / Zoom" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="inputCollaboratingParties" class="form-label fw-semibold">Pihak yang Diajak Kerjasama <span class="text-muted fw-normal small">(Opsional)</span></label>
                        <input type="text" class="form-control" id="inputCollaboratingParties" name="collaborating_parties" maxlength="2000" placeholder="Contoh: Pemkot Surabaya, Kampus ITS/UNAIR, LP Ma'arif NU, atau Mitra Industri">
                        <div class="form-text small">Kosongkan apabila kegiatan dilaksanakan secara mandiri oleh ISNU.</div>
                    </div>

                    <div class="mb-3">
                        <label for="inputObjective" class="form-label fw-semibold">Tujuan Kegiatan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="inputObjective" name="objective" rows="3" placeholder="Jelaskan tujuan dan sasaran utama dari kegiatan yang diusulkan..." required></textarea>
                    </div>

                    <div class="mb-2">
                        <label for="inputDescription" class="form-label fw-semibold">Deskripsi Kegiatan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="inputDescription" name="description" rows="6" placeholder="Uraikan konsep acara, sasaran peserta, rencana narasumber, susunan acara, dan hasil yang diharapkan..."></textarea>
                        <div class="form-text small">Gunakan editor di atas untuk memformat teks tebal, miring, daftar poin, maupun tabel rincian kegiatan.</div>
                    </div>

                    <div id="proposalSubmitProgress" class="progress mt-3 d-none" style="height: 6px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 100%"></div>
                    </div>
            </div>
            <div class="modal-footer bg-light border-0 rounded-bottom-4">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-isnu-primary rounded-pill px-4 fw-bold" id="btnSubmitProposal">
                    <span class="spinner-border spinner-border-sm d-none me-1" id="spinnerSubmitProposal" role="status" aria-hidden="true"></span>
                    <i class="bi bi-send-fill me-1" id="iconSubmitProposal"></i>
                    <span id="textSubmitProposal">Kirim Usulan</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal 2: Detail Usulan Kegiatan --}}
<div class="modal fade" id="modalProposalDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-light border-bottom rounded-top-4">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-file-earmark-text text-success me-2"></i> Detail Usulan Kegiatan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4" id="proposalDetailBody">
                <div class="text-center py-4 text-muted">
                    <div class="spinner-border text-success mb-2" role="status"></div>
                    <div class="small">Memuat detail usulan...</div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 rounded-bottom-4" id="proposalDetailFooter">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal 3: Konfirmasi Hapus Usulan --}}
<div class="modal fade" id="modalDeleteProposal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-danger text-white border-0 rounded-top-4">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-trash3-fill me-2"></i> Hapus Usulan Kegiatan
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="deleteProposalId" value="">
                <p class="mb-1 text-dark">Apakah Anda yakin ingin menghapus usulan kegiatan berikut?</p>
                <div class="p-3 bg-light rounded-3 fw-bold text-danger mb-2" id="deleteProposalTitle"></div>
                <p class="small text-muted mb-0">Tindakan ini tidak dapat dibatalkan.</p>
                <div id="deleteProposalProgress" class="progress mt-3 d-none" style="height: 5px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-danger" style="width: 100%"></div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 rounded-bottom-4">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" id="btnConfirmDeleteProposal">
                    <span class="spinner-border spinner-border-sm d-none me-1" id="spinnerDeleteProposal" role="status"></span>
                    <span>Ya, Hapus</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal 4 & 5: Khusus Ketua / Sekretaris PC ISNU (Jadikan Kegiatan Resmi & Tolak) --}}
@if($canApprove)
<div class="modal fade" id="modalApproveProposal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="approveProposalForm" class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-success text-white border-0 rounded-top-4">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-patch-check-fill me-2"></i> Jadikan Kegiatan Resmi ISNU
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                    <input type="hidden" id="approveProposalId" value="">

                    <div class="alert alert-success border-0 rounded-3 small mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Data di bawah otomatis diisi dari usulan <strong id="approveProposerInfo"></strong>. Lengkapi jadwal &amp; lokasi untuk langsung memasukkannya ke daftar <strong>Kegiatan Resmi PC ISNU</strong>.
                    </div>

                    <div id="approveFormErrors" class="alert alert-danger d-none rounded-3 small"></div>

                    <div class="mb-3">
                        <label for="approveTitle" class="form-label fw-semibold">Judul Kegiatan Resmi <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="approveTitle" name="title" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="approveOwnerKey" class="form-label fw-semibold">Seksi / Pokja Pengampu</label>
                            <select class="form-select" id="approveOwnerKey" name="owner_key">
                                <option value="general">Umum / Lintas Bidang PC ISNU</option>
                                @if($pcSections->isNotEmpty())
                                    <optgroup label="Seksi / Bidang PC ISNU">
                                        @foreach($pcSections as $sec)
                                            <option value="section:{{ $sec->id }}">{{ $sec->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if($pcWorkgroups->isNotEmpty())
                                    <optgroup label="Kelompok Kerja (Pokja) PC ISNU">
                                        @foreach($pcWorkgroups as $wg)
                                            <option value="workgroup:{{ $wg->id }}">Pokja: {{ $wg->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="approveProgramId" class="form-label fw-semibold">Program Kerja Terkait <span class="text-muted fw-normal small">(Opsional)</span></label>
                            <select class="form-select" id="approveProgramId" name="program_id">
                                <option value="">-- Tidak terikat program kerja --</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="approveEventDate" class="form-label fw-semibold">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="approveEventDate" name="event_date" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label for="approveStartTime" class="form-label fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="approveStartTime" name="start_time" value="09:00" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label for="approveEndTime" class="form-label fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="approveEndTime" name="end_time" value="12:00" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="approveMethod" class="form-label fw-semibold">Metode Pelaksanaan <span class="text-danger">*</span></label>
                            <select class="form-select" id="approveMethod" name="method" required>
                                <option value="luring">Luring (Tatap Muka)</option>
                                <option value="daring">Daring (Online)</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label for="approveLocation" class="form-label fw-semibold">Lokasi / Media Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="approveLocation" name="location" placeholder="Contoh: Aula PCNU Kota Surabaya / Zoom Meeting" required>
                        </div>
                    </div>

                    <div class="mb-3 d-none" id="approveMeetingLinkWrapper">
                        <label for="approveMeetingLink" class="form-label fw-semibold">Link Meeting Daring <span class="text-danger">*</span></label>
                        <input type="url" class="form-control" id="approveMeetingLink" name="meeting_link" placeholder="https://zoom.us/j/...">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="approvePresenceStart" class="form-label fw-semibold">Mulai Presensi</label>
                            <input type="datetime-local" class="form-control" id="approvePresenceStart" name="presence_start_at">
                        </div>
                        <div class="col-md-6">
                            <label for="approvePresenceEnd" class="form-label fw-semibold">Selesai Presensi</label>
                            <input type="datetime-local" class="form-control" id="approvePresenceEnd" name="presence_end_at">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label for="approveBudget" class="form-label fw-semibold">Estimasi Anggaran (Rp) <span class="text-muted fw-normal small">(Opsional)</span></label>
                            <input type="number" class="form-control" id="approveBudget" name="budget" min="0" step="1000" placeholder="0">
                        </div>
                        <div class="col-md-7 d-flex align-items-end gap-4 pb-1">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="approveRsvpEnabled" name="rsvp_enabled" value="1" checked>
                                <label class="form-check-label small fw-semibold" for="approveRsvpEnabled">Aktifkan RSVP</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="approveCertEnabled" name="certificate_enabled" value="1" checked>
                                <label class="form-check-label small fw-semibold" for="approveCertEnabled">Aktifkan Sertifikat</label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="approveDescription" class="form-label fw-semibold">Deskripsi Kegiatan Resmi</label>
                        <textarea class="form-control" id="approveDescription" name="description" rows="4"></textarea>
                    </div>

                    <div class="mb-2">
                        <label for="approveReviewNotes" class="form-label fw-semibold">Catatan Persetujuan untuk Pengusul <span class="text-muted fw-normal small">(Opsional)</span></label>
                        <textarea class="form-control" id="approveReviewNotes" name="review_notes" rows="2" placeholder="Contoh: Disetujui untuk diagendakan bersama seksi terkait."></textarea>
                    </div>

                    <div id="approveSubmitProgress" class="progress mt-3 d-none" style="height: 6px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 100%"></div>
                    </div>
            </div>
            <div class="modal-footer bg-light border-0 rounded-bottom-4">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold" id="btnSubmitApprove">
                    <span class="spinner-border spinner-border-sm d-none me-1" id="spinnerSubmitApprove" role="status"></span>
                    <i class="bi bi-check2-circle me-1" id="iconSubmitApprove"></i>
                    <span>Simpan &amp; Jadikan Kegiatan Resmi</span>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalRejectProposal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-danger text-white border-0 rounded-top-4">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-x-circle-fill me-2"></i> Tolak Usulan Kegiatan
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="rejectProposalForm">
                <div class="modal-body p-4">
                    <input type="hidden" id="rejectProposalId" value="">
                    <p class="small text-muted mb-2">Usulan yang akan ditolak:</p>
                    <div class="p-2.5 bg-light rounded-3 fw-bold text-dark mb-3" id="rejectProposalTitle"></div>

                    <div id="rejectFormErrors" class="alert alert-danger d-none rounded-3 small"></div>

                    <div class="mb-2">
                        <label for="rejectReviewNotes" class="form-label fw-semibold">Catatan / Alasan Penolakan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="rejectReviewNotes" name="review_notes" rows="3" placeholder="Tuliskan alasan atau saran penyesuaian untuk pengusul..." required></textarea>
                    </div>

                    <div id="rejectSubmitProgress" class="progress mt-3 d-none" style="height: 5px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-danger" style="width: 100%"></div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold" id="btnSubmitReject">
                        <span class="spinner-border spinner-border-sm d-none me-1" id="spinnerSubmitReject" role="status"></span>
                        <span>Konfirmasi Tolak</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js" referrerpolicy="origin"></script>
@php
    $ownerProgramsMap = [];
    foreach ($pcSections as $sec) {
        $ownerProgramsMap['section:'.$sec->id] = $sec->programs->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values()->all();
    }
    foreach ($pcWorkgroups as $wg) {
        $ownerProgramsMap['workgroup:'.$wg->id] = $wg->programs->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values()->all();
    }
@endphp
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const indexUrl = @json(route($routePrefix.'.index'));
    const storeUrl = @json(route($routePrefix.'.store'));
    const showBaseUrl = @json(url($isAdminArea ? '/admin/usulan-kegiatan' : '/member/usulan-kegiatan'));
    const approveBaseUrl = @json(url('/admin/usulan-kegiatan'));
    const isAdminArea = @json($isAdminArea);
    const canApprove = @json($canApprove);
    const ownerProgramsMap = @json($ownerProgramsMap);

    const listContainer = document.getElementById('proposalListContainer');
    const filterSearch = document.getElementById('filterSearch');
    const filterStatus = document.getElementById('filterStatus');
    const filterOwner = document.getElementById('filterOwner');
    const filterProgress = document.getElementById('proposalFilterProgress');

    const modalFormEl = document.getElementById('modalProposalForm');
    const modalForm = bootstrap.Modal.getOrCreateInstance(modalFormEl);
    const proposalForm = document.getElementById('proposalForm');
    const modalDetailEl = document.getElementById('modalProposalDetail');
    const modalDetail = bootstrap.Modal.getOrCreateInstance(modalDetailEl);
    const modalDeleteEl = document.getElementById('modalDeleteProposal');
    const modalDelete = bootstrap.Modal.getOrCreateInstance(modalDeleteEl);

    const modalApproveEl = document.getElementById('modalApproveProposal');
    const modalApprove = modalApproveEl ? bootstrap.Modal.getOrCreateInstance(modalApproveEl) : null;
    const modalRejectEl = document.getElementById('modalRejectProposal');
    const modalReject = modalRejectEl ? bootstrap.Modal.getOrCreateInstance(modalRejectEl) : null;

    // Bootstrap 5 Modal focus trap fix for TinyMCE dialogs (link, table, etc.)
    document.addEventListener('focusin', (e) => {
        if (e.target.closest('.tox-tinymce, .tox-tinymce-aux, .moxman-window, .tam-assetmanager-root') !== null) {
            e.stopImmediatePropagation();
        }
    });

    let pendingDescriptionHtml = '';

    function setProposalDescriptionEditorContent(html) {
        pendingDescriptionHtml = html || '';
        const textarea = document.getElementById('inputDescription');
        if (textarea) {
            textarea.value = pendingDescriptionHtml;
        }
        if (typeof tinymce !== 'undefined') {
            const editor = tinymce.get('inputDescription');
            if (editor) {
                editor.setContent(pendingDescriptionHtml);
            }
        }
    }

    function ensureProposalTinyMce() {
        if (typeof tinymce === 'undefined') {
            return;
        }
        const existing = tinymce.get('inputDescription');
        if (existing) {
            existing.setContent(pendingDescriptionHtml || '');
            return;
        }
        tinymce.init({
            selector: '#inputDescription',
            license_key: 'gpl',
            height: 280,
            menubar: false,
            branding: false,
            promotion: false,
            statusbar: false,
            plugins: 'lists link table autolink wordcount',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table link | removeformat',
            content_style: 'body { font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, sans-serif; font-size: 14px; color: #334155; line-height: 1.65; } table { border-collapse: collapse; width: 100%; } table th, table td { border: 1px solid #cbd5e1; padding: 6px 8px; }',
            setup: function (editor) {
                editor.on('init', function () {
                    editor.setContent(pendingDescriptionHtml || '');
                });
            },
        });
    }

    modalFormEl.addEventListener('shown.bs.modal', function () {
        ensureProposalTinyMce();
    });

    function notify(title, message, type = 'success') {
        if (isAdminArea) {
            window.dispatchEvent(new CustomEvent('show-toast', { detail: { title, message, type } }));
            return;
        }
        const container = document.getElementById('memberProposalToastContainer');
        if (!container) return;
        const bgClass = type === 'error' ? 'bg-danger' : (type === 'info' ? 'bg-info text-dark' : 'bg-success');
        const iconClass = type === 'error' ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill';
        const el = document.createElement('div');
        el.className = `toast show align-items-center text-white border-0 mb-2 shadow-lg rounded-3 ${bgClass}`;
        el.style.pointerEvents = 'auto';
        el.innerHTML = `<div class="d-flex"><div class="toast-body d-flex align-items-start gap-2"><i class="bi ${iconClass} fs-5"></i><div><strong class="d-block">${escapeHtml(title)}</strong><span class="small">${escapeHtml(message)}</span></div></div><button type="button" class="btn-close btn-close-white me-2 m-auto" aria-label="Tutup"></button></div>`;
        el.querySelector('.btn-close')?.addEventListener('click', () => el.remove());
        container.appendChild(el);
        setTimeout(() => el.remove(), 4500);
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    function nl2brEscaped(str) {
        return escapeHtml(str).replace(/\n/g, '<br>');
    }

    function showFormErrors(containerEl, data) {
        if (!containerEl) return;
        let html = '';
        if (data && data.errors) {
            const list = Object.values(data.errors).flat().map(msg => `<li>${escapeHtml(msg)}</li>`).join('');
            html = `<ul class="mb-0 ps-3">${list}</ul>`;
        } else {
            html = escapeHtml(data?.message || 'Terjadi kesalahan saat memproses permintaan.');
        }
        containerEl.innerHTML = html;
        containerEl.classList.remove('d-none');
    }

    function updateStats(stats) {
        if (!stats) return;
        document.getElementById('statTotal').textContent = stats.total ?? 0;
        document.getElementById('statMenunggu').textContent = stats.menunggu ?? 0;
        document.getElementById('statDisetujui').textContent = stats.disetujui ?? 0;
        document.getElementById('statDitolak').textContent = stats.ditolak ?? 0;
    }

    let searchTimer = null;
    async function fetchProposals(pageUrl = null) {
        filterProgress.classList.remove('d-none');
        try {
            let targetUrl = pageUrl;
            if (!targetUrl) {
                const params = new URLSearchParams();
                if (filterSearch.value.trim() !== '') params.set('search', filterSearch.value.trim());
                if (filterStatus.value !== '') params.set('status', filterStatus.value);
                if (filterOwner.value !== '') params.set('owner_key', filterOwner.value);
                const qs = params.toString();
                targetUrl = qs ? `${indexUrl}?${qs}` : indexUrl;
            }
            const res = await fetch(targetUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (data.success) {
                listContainer.innerHTML = data.html;
                updateStats(data.stats);
            }
        } catch (err) {
            console.error(err);
        } finally {
            filterProgress.classList.add('d-none');
        }
    }

    filterSearch.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchProposals(), 320);
    });
    filterStatus.addEventListener('change', () => fetchProposals());
    filterOwner.addEventListener('change', () => fetchProposals());

    // Open Create Modal
    document.getElementById('btnOpenCreateProposal').addEventListener('click', function () {
        proposalForm.reset();
        document.getElementById('proposalFormId').value = '';
        setProposalDescriptionEditorContent('');
        document.getElementById('modalProposalFormTitle').innerHTML = '<i class="bi bi-lightbulb-fill me-2"></i> Ajukan Usulan Kegiatan';
        document.getElementById('textSubmitProposal').textContent = 'Kirim Usulan';
        document.getElementById('proposalFormErrors').classList.add('d-none');
        modalForm.show();
    });

    // Submit Create / Update Proposal
    proposalForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (typeof tinymce !== 'undefined') {
            const editor = tinymce.get('inputDescription');
            if (editor) {
                editor.save();
            }
        }
        const id = document.getElementById('proposalFormId').value;
        const btn = document.getElementById('btnSubmitProposal');
        const spinner = document.getElementById('spinnerSubmitProposal');
        const icon = document.getElementById('iconSubmitProposal');
        const progress = document.getElementById('proposalSubmitProgress');
        const errBox = document.getElementById('proposalFormErrors');

        errBox.classList.add('d-none');
        btn.disabled = true;
        spinner.classList.remove('d-none');
        icon.classList.add('d-none');
        progress.classList.remove('d-none');

        const formData = new FormData(proposalForm);
        let url = storeUrl;
        if (id) {
            url = `${showBaseUrl}/${id}`;
            formData.append('_method', 'PUT');
        }

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showFormErrors(errBox, data);
                return;
            }
            modalForm.hide();
            notify('Berhasil!', data.message || 'Usulan kegiatan berhasil disimpan.', 'success');
            await fetchProposals();
        } catch (err) {
            showFormErrors(errBox, { message: 'Gagal terhubung ke server. Silakan coba lagi.' });
        } finally {
            btn.disabled = false;
            spinner.classList.add('d-none');
            icon.classList.remove('d-none');
            progress.classList.add('d-none');
        }
    });

    async function loadProposalDetail(id) {
        const res = await fetch(`${showBaseUrl}/${id}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Gagal memuat detail usulan.');
        }
        return data.proposal;
    }

    function syncApprovePrograms(ownerKey) {
        const progSelect = document.getElementById('approveProgramId');
        if (!progSelect) return;
        const programs = ownerProgramsMap[ownerKey] || [];
        progSelect.innerHTML = '<option value="">-- Tidak terikat program kerja --</option>';
        programs.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = p.name;
            progSelect.appendChild(opt);
        });
    }

    function syncPresenceInputsFromSchedule() {
        const dateVal = document.getElementById('approveEventDate')?.value;
        const startVal = document.getElementById('approveStartTime')?.value || '09:00';
        const endVal = document.getElementById('approveEndTime')?.value || '12:00';
        if (dateVal) {
            document.getElementById('approvePresenceStart').value = `${dateVal}T${startVal}`;
            document.getElementById('approvePresenceEnd').value = `${dateVal}T${endVal}`;
        }
    }

    if (canApprove) {
        document.getElementById('approveOwnerKey')?.addEventListener('change', function () {
            syncApprovePrograms(this.value);
        });
        document.getElementById('approveMethod')?.addEventListener('change', function () {
            const wrap = document.getElementById('approveMeetingLinkWrapper');
            const linkInput = document.getElementById('approveMeetingLink');
            if (this.value === 'daring') {
                wrap.classList.remove('d-none');
                linkInput.required = true;
            } else {
                wrap.classList.add('d-none');
                linkInput.required = false;
                linkInput.value = '';
            }
        });
        ['approveEventDate', 'approveStartTime', 'approveEndTime'].forEach(fieldId => {
            document.getElementById(fieldId)?.addEventListener('change', syncPresenceInputsFromSchedule);
        });
    }

    async function openApproveModal(id) {
        if (!modalApprove) return;
        try {
            const p = await loadProposalDetail(id);
            document.getElementById('approveProposalId').value = p.id;
            document.getElementById('approveProposerInfo').textContent = `${p.proposer_name} (${p.proposer_status})`;
            document.getElementById('approveTitle').value = p.title;
            const ownerSelect = document.getElementById('approveOwnerKey');
            ownerSelect.value = p.owner_key || 'general';
            syncApprovePrograms(ownerSelect.value);
            document.getElementById('approveEventDate').value = p.default_event_date || '';
            document.getElementById('approveStartTime').value = '09:00';
            document.getElementById('approveEndTime').value = '12:00';
            syncPresenceInputsFromSchedule();
            document.getElementById('approveMethod').value = 'luring';
            document.getElementById('approveMeetingLinkWrapper').classList.add('d-none');
            document.getElementById('approveMeetingLink').required = false;
            document.getElementById('approveMeetingLink').value = '';
            document.getElementById('approveLocation').value = p.planned_location || '';
            document.getElementById('approveBudget').value = '';
            document.getElementById('approveDescription').value = p.composed_description || p.description || '';
            document.getElementById('approveReviewNotes').value = '';
            document.getElementById('approveFormErrors').classList.add('d-none');
            modalApprove.show();
        } catch (err) {
            notify('Gagal!', err.message, 'error');
        }
    }

    // Delegated Click Events inside Proposal List
    listContainer.addEventListener('click', async function (e) {
        const pageLink = e.target.closest('.proposal-pagination a.page-link');
        if (pageLink) {
            e.preventDefault();
            fetchProposals(pageLink.getAttribute('href'));
            return;
        }

        const viewBtn = e.target.closest('.btn-view-proposal');
        if (viewBtn) {
            const id = viewBtn.getAttribute('data-id');
            const detailBody = document.getElementById('proposalDetailBody');
            const detailFooter = document.getElementById('proposalDetailFooter');
            detailBody.innerHTML = '<div class="text-center py-4 text-muted"><div class="spinner-border text-success mb-2" role="status"></div><div class="small">Memuat detail usulan...</div></div>';
            detailFooter.innerHTML = '<button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>';
            modalDetail.show();

            try {
                const p = await loadProposalDetail(id);
                const statusClass = p.status === 'disetujui'
                    ? 'bg-success-subtle text-success border border-success-subtle'
                    : (p.status === 'ditolak' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle');

                let reviewHtml = '';
                if (p.status !== 'menunggu') {
                    reviewHtml = `
                        <div class="p-3 rounded-3 mt-3 ${p.status === 'disetujui' ? 'bg-success-subtle border border-success-subtle' : 'bg-danger-subtle border border-danger-subtle'}">
                            <div class="fw-bold small mb-1">${p.status === 'disetujui' ? 'Disetujui Menjadi Kegiatan Resmi ISNU' : 'Usulan Ditolak'}</div>
                            <div class="small text-dark">Ditinjau oleh: <strong>${escapeHtml(p.reviewer_name || 'Ketua / Sekretaris PC ISNU')}</strong> (${escapeHtml(p.reviewed_at_formatted || '-')})</div>
                            ${p.review_notes ? `<div class="small mt-1"><strong>Catatan:</strong> ${nl2brEscaped(p.review_notes)}</div>` : ''}
                            ${p.event_url ? `<div class="mt-2"><a href="${escapeHtml(p.event_url)}" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold"><i class="bi bi-box-arrow-up-right me-1"></i> Buka Kegiatan Resmi: ${escapeHtml(p.event_title || '')}</a></div>` : ''}
                        </div>
                    `;
                }

                detailBody.innerHTML = `
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <span class="badge ${statusClass} rounded-pill px-3 py-1.5 fw-semibold">${escapeHtml(p.status_label)}</span>
                        <small class="text-muted"><i class="bi bi-clock me-1"></i> Diajukan ${escapeHtml(p.created_at_formatted)}</small>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">${escapeHtml(p.title)}</h5>
                    <div class="mb-3">
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 fw-semibold">
                            <i class="bi bi-diagram-2 me-1"></i> ${escapeHtml(p.owner_label)}
                        </span>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 h-100">
                                <div class="small text-muted fw-semibold mb-1"><i class="bi bi-calendar-event text-success me-1"></i> Rencana Pelaksanaan &amp; Tempat</div>
                                <div class="fw-semibold text-dark small">
                                    ${p.planned_date_formatted ? `<div>${escapeHtml(p.planned_date_formatted)}</div>` : ''}
                                    <div>${escapeHtml(p.planned_schedule)}</div>
                                    ${p.planned_location ? `<div class="mt-1 text-secondary"><i class="bi bi-geo-alt-fill text-danger me-1"></i>${escapeHtml(p.planned_location)}</div>` : ''}
                                </div>
                                ${p.collaborating_parties ? `<div class="mt-2 pt-2 border-top small"><span class="text-muted d-block" style="font-size:0.74rem;">Pihak yang Diajak Kerjasama:</span><strong class="text-dark">${escapeHtml(p.collaborating_parties)}</strong></div>` : ''}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 h-100">
                                <div class="small text-muted fw-semibold mb-1"><i class="bi bi-person-badge text-success me-1"></i> Identitas Pengusul</div>
                                <div class="fw-bold text-dark small">${escapeHtml(p.proposer_name)}</div>
                                <div class="small text-muted">${escapeHtml(p.proposer_status)}</div>
                                ${p.proposer_member_number ? `<div class="font-monospace small text-success">${escapeHtml(p.proposer_member_number)}</div>` : ''}
                                ${p.proposer_phone ? `<div class="small text-muted">HP/WA: ${escapeHtml(p.proposer_phone)}</div>` : ''}
                                ${p.proposer_origin ? `<div class="small text-muted">Unit/Asal: ${escapeHtml(p.proposer_origin)}</div>` : ''}
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="small fw-bold text-uppercase text-muted mb-1">Tujuan Kegiatan</div>
                        <div class="p-3 border rounded-3 bg-white small">${nl2brEscaped(p.objective)}</div>
                    </div>

                    <div class="mb-2">
                        <div class="small fw-bold text-uppercase text-muted mb-1">Deskripsi Kegiatan</div>
                        <div class="p-3 border rounded-3 bg-white small proposal-description-html">${p.description_is_html ? p.description : nl2brEscaped(p.description)}</div>
                    </div>
                    ${reviewHtml}
                `;

                if (p.can_approve) {
                    detailFooter.innerHTML = `
                        <button type="button" class="btn btn-outline-danger rounded-pill px-3" id="btnDetailReject"><i class="bi bi-x-circle me-1"></i> Tolak</button>
                        <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" id="btnDetailApprove"><i class="bi bi-check2-circle me-1"></i> Jadikan Kegiatan Resmi</button>
                        <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                    `;
                    document.getElementById('btnDetailApprove')?.addEventListener('click', () => {
                        modalDetail.hide();
                        openApproveModal(p.id);
                    });
                    document.getElementById('btnDetailReject')?.addEventListener('click', () => {
                        modalDetail.hide();
                        document.getElementById('rejectProposalId').value = p.id;
                        document.getElementById('rejectProposalTitle').textContent = p.title;
                        document.getElementById('rejectReviewNotes').value = '';
                        document.getElementById('rejectFormErrors').classList.add('d-none');
                        modalReject?.show();
                    });
                }
            } catch (err) {
                detailBody.innerHTML = `<div class="alert alert-danger rounded-3 mb-0">${escapeHtml(err.message)}</div>`;
            }
            return;
        }

        const editBtn = e.target.closest('.btn-edit-proposal');
        if (editBtn) {
            const id = editBtn.getAttribute('data-id');
            try {
                const p = await loadProposalDetail(id);
                document.getElementById('proposalFormId').value = p.id;
                document.getElementById('inputTitle').value = p.title;
                document.getElementById('inputOwnerKey').value = p.owner_key || 'general';
                document.getElementById('inputPlannedDate').value = p.planned_date || '';
                document.getElementById('inputPlannedSchedule').value = p.planned_schedule || '';
                document.getElementById('inputPlannedLocation').value = p.planned_location || '';
                document.getElementById('inputCollaboratingParties').value = p.collaborating_parties || '';
                document.getElementById('inputObjective').value = p.objective || '';
                setProposalDescriptionEditorContent(p.description || '');
                document.getElementById('modalProposalFormTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i> Ubah Usulan Kegiatan';
                document.getElementById('textSubmitProposal').textContent = 'Simpan Perubahan';
                document.getElementById('proposalFormErrors').classList.add('d-none');
                modalForm.show();
            } catch (err) {
                notify('Gagal!', err.message, 'error');
            }
            return;
        }

        const deleteBtn = e.target.closest('.btn-delete-proposal');
        if (deleteBtn) {
            document.getElementById('deleteProposalId').value = deleteBtn.getAttribute('data-id');
            document.getElementById('deleteProposalTitle').textContent = deleteBtn.getAttribute('data-title');
            modalDelete.show();
            return;
        }

        const approveBtn = e.target.closest('.btn-approve-proposal');
        if (approveBtn) {
            openApproveModal(approveBtn.getAttribute('data-id'));
            return;
        }

        const rejectBtn = e.target.closest('.btn-reject-proposal');
        if (rejectBtn && modalReject) {
            document.getElementById('rejectProposalId').value = rejectBtn.getAttribute('data-id');
            document.getElementById('rejectProposalTitle').textContent = rejectBtn.getAttribute('data-title');
            document.getElementById('rejectReviewNotes').value = '';
            document.getElementById('rejectFormErrors').classList.add('d-none');
            modalReject.show();
        }
    });

    // Confirm Delete Proposal
    document.getElementById('btnConfirmDeleteProposal').addEventListener('click', async function () {
        const id = document.getElementById('deleteProposalId').value;
        const btn = this;
        const spinner = document.getElementById('spinnerDeleteProposal');
        const progress = document.getElementById('deleteProposalProgress');

        btn.disabled = true;
        spinner.classList.remove('d-none');
        progress.classList.remove('d-none');

        try {
            const res = await fetch(`${showBaseUrl}/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                notify('Gagal!', data.message || 'Gagal menghapus usulan.', 'error');
                return;
            }
            modalDelete.hide();
            notify('Berhasil!', data.message || 'Usulan kegiatan dihapus.', 'success');
            await fetchProposals();
        } catch (err) {
            notify('Gagal!', 'Gagal terhubung ke server.', 'error');
        } finally {
            btn.disabled = false;
            spinner.classList.add('d-none');
            progress.classList.add('d-none');
        }
    });

    // Approve & Convert to Official Event
    document.getElementById('approveProposalForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const id = document.getElementById('approveProposalId').value;
        const btn = document.getElementById('btnSubmitApprove');
        const spinner = document.getElementById('spinnerSubmitApprove');
        const icon = document.getElementById('iconSubmitApprove');
        const progress = document.getElementById('approveSubmitProgress');
        const errBox = document.getElementById('approveFormErrors');

        errBox.classList.add('d-none');
        btn.disabled = true;
        spinner.classList.remove('d-none');
        icon.classList.add('d-none');
        progress.classList.remove('d-none');

        const formData = new FormData(this);
        if (!document.getElementById('approveRsvpEnabled').checked) {
            formData.set('rsvp_enabled', '0');
        }
        if (!document.getElementById('approveCertEnabled').checked) {
            formData.set('certificate_enabled', '0');
        }

        try {
            const res = await fetch(`${approveBaseUrl}/${id}/approve`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showFormErrors(errBox, data);
                return;
            }
            modalApprove.hide();
            notify('Kegiatan Resmi Dibuat!', data.message || 'Usulan berhasil menjadi kegiatan resmi ISNU.', 'success');
            await fetchProposals();
        } catch (err) {
            showFormErrors(errBox, { message: 'Gagal terhubung ke server.' });
        } finally {
            btn.disabled = false;
            spinner.classList.add('d-none');
            icon.classList.remove('d-none');
            progress.classList.add('d-none');
        }
    });

    // Reject Proposal
    document.getElementById('rejectProposalForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const id = document.getElementById('rejectProposalId').value;
        const btn = document.getElementById('btnSubmitReject');
        const spinner = document.getElementById('spinnerSubmitReject');
        const progress = document.getElementById('rejectSubmitProgress');
        const errBox = document.getElementById('rejectFormErrors');

        errBox.classList.add('d-none');
        btn.disabled = true;
        spinner.classList.remove('d-none');
        progress.classList.remove('d-none');

        const formData = new FormData(this);
        try {
            const res = await fetch(`${approveBaseUrl}/${id}/reject`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showFormErrors(errBox, data);
                return;
            }
            modalReject.hide();
            notify('Usulan Ditolak', data.message || 'Usulan telah ditolak.', 'info');
            await fetchProposals();
        } catch (err) {
            showFormErrors(errBox, { message: 'Gagal terhubung ke server.' });
        } finally {
            btn.disabled = false;
            spinner.classList.add('d-none');
            progress.classList.add('d-none');
        }
    });
});
</script>
@endsection
