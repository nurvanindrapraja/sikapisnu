@extends('layouts.admin')

@section('title', 'Arsip Dokumen Penting ISNU')
@section('header_title', 'Arsip Dokumen Penting ISNU')

@section('styles')
<style>
    /* Slide-in Status Notification (Slide Show Toast) */
    .doc-slide-stack {
        position: fixed;
        top: 84px;
        right: 20px;
        z-index: 1090;
        display: flex;
        flex-direction: column;
        gap: 10px;
        max-width: 420px;
        width: calc(100vw - 32px);
        pointer-events: none;
    }

    .doc-slide-toast {
        pointer-events: auto;
        border-radius: 14px;
        box-shadow: 0 14px 36px rgba(15, 23, 42, 0.18);
        overflow: hidden;
        transform: translateX(120%);
        opacity: 0;
        animation: docSlideIn 0.38s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    .doc-slide-toast.is-hiding {
        animation: docSlideOut 0.32s cubic-bezier(0.4, 0, 1, 1) forwards;
    }

    .doc-slide-toast .doc-slide-bar {
        height: 4px;
        width: 100%;
        transform-origin: left center;
        animation: docCountdown linear forwards;
    }

    @keyframes docSlideIn {
        from {
            transform: translateX(120%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes docSlideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(120%);
            opacity: 0;
        }
    }

    @keyframes docCountdown {
        from {
            transform: scaleX(1);
        }
        to {
            transform: scaleX(0);
        }
    }
</style>
@endsection

@section('content')
<!-- Floating Slide-Show Status Notification Container -->
<div id="docSlideAlertContainer" class="doc-slide-stack" aria-live="polite" aria-atomic="true"></div>

<!-- Header & Summary Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px;">
                    <i class="bi bi-file-earmark-lock2-fill fs-4"></i>
                </div>
                <div>
                    <small class="text-muted fw-semibold d-block">Total Arsip Dokumen</small>
                    <h3 class="fw-bold text-dark m-0" id="statTotalDocs">{{ $stats['total'] }}</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px;">
                    <i class="bi bi-file-earmark-check-fill fs-4"></i>
                </div>
                <div>
                    <small class="text-muted fw-semibold d-block">Nota Kesepahaman / MoU &amp; PKS</small>
                    <h3 class="fw-bold text-dark m-0" id="statMouPks">{{ $stats['mou_pks'] }}</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="bg-warning-subtle text-warning-emphasis rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px;">
                    <i class="bi bi-cloud-arrow-up-fill fs-4"></i>
                </div>
                <div>
                    <small class="text-muted fw-semibold d-block">Diunggah Bulan Ini</small>
                    <h3 class="fw-bold text-dark m-0" id="statThisMonth">{{ $stats['this_month'] }}</h3>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Table Card -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 p-3 p-md-4 pb-2 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h5 class="fw-bold text-dark m-0">
                    <i class="bi bi-folder-check text-success me-2"></i>
                    Daftar Dokumen Penting ISNU
                </h5>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 small">
                    <i class="bi bi-shield-lock-fill me-1"></i> Khusus Pengurus Inti PC
                </span>
            </div>
            <small class="text-muted">
                Penyimpanan terpusat dokumen resmi seperti Nota Kesepahaman (MoU), Perjanjian Kerjasama (PKS), dan legalitas ISNU (format PDF).
            </small>
        </div>

        @if($canManage)
            <button type="button"
                    id="btnOpenAddDocModal"
                    class="btn btn-sm btn-isnu-primary rounded-pill px-3 py-2 fw-semibold shadow-sm flex-shrink-0">
                <i class="bi bi-cloud-upload-fill me-1"></i> Unggah Dokumen Baru
            </button>
        @else
            <span class="badge bg-light text-secondary border rounded-pill px-3 py-2 small flex-shrink-0">
                <i class="bi bi-eye-fill me-1"></i> Mode Lihat &amp; Unduh
            </span>
        @endif
    </div>

    <!-- Live Search & Category Filter Toolbar -->
    <div class="px-3 px-md-4 pb-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
        <div class="d-flex flex-column flex-sm-row gap-2 flex-grow-1" style="max-width: 640px;">
            <div class="input-group input-group-sm flex-grow-1">
                <span class="input-group-text bg-light border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text"
                       id="docSearchInput"
                       value="{{ $search ?? '' }}"
                       autocomplete="off"
                       class="form-control border-start-0"
                       placeholder="Ketik judul, nomor dokumen, atau pengunggah..."
                       aria-label="Cari dokumen penting">
                <button type="button"
                        id="docSearchClear"
                        class="btn btn-outline-secondary {{ ($search ?? '') === '' ? 'd-none' : '' }}"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <select id="docCategoryFilter" class="form-select form-select-sm" style="max-width: 230px;" aria-label="Filter kategori dokumen">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ ($category ?? '') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Progress Bar Live Search / Sort -->
    <div id="docTableProgress" class="progress rounded-0 d-none" style="height: 4px;" role="progressbar" aria-label="Memuat daftar dokumen">
        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success w-100"></div>
    </div>

    <div class="card-body p-0" id="docTableContainer">
        @include('admin.important_documents.partials.table')
    </div>
</div>

@if($canManage)
<!-- Modal Entri & Upload / Edit Dokumen Penting (AJAX) -->
<div class="modal fade" id="modalImportantDocument" data-bs-backdrop="static" tabindex="-1" aria-labelledby="modalImportantDocumentLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-isnu text-white border-0 py-3 px-4">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2 m-0" id="modalImportantDocumentLabel">
                    <i class="bi bi-cloud-upload-fill text-warning fs-5"></i>
                    <span id="docModalTitleText">Unggah Dokumen Penting ISNU</span>
                </h6>
                <button type="button" id="docModalCloseX" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <form id="importantDocumentForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="docFormMethod" name="_method" value="POST">

                <div class="modal-body p-4">
                    <div id="docFormErrorAlert" class="alert alert-danger rounded-3 small d-none mb-3" role="alert"></div>

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="docTitleInput" class="form-label fw-semibold small">
                                Judul Dokumen <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="docTitleInput"
                                   name="title"
                                   class="form-control"
                                   placeholder="Contoh: Nota Kesepahaman (MoU) PC ISNU Surabaya dengan Universitas Airlangga"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="docNumberInput" class="form-label fw-semibold small">
                                Nomor Dokumen <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="docNumberInput"
                                   name="document_number"
                                   class="form-control"
                                   placeholder="Contoh: 012/MoU/PC-ISNU-SBY/XII/2026"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="docIssuedDateInput" class="form-label fw-semibold small">
                                Tanggal Penerbitan Dokumen <span class="text-danger">*</span>
                            </label>
                            <input type="date"
                                   id="docIssuedDateInput"
                                   name="issued_date"
                                   class="form-control"
                                   required>
                        </div>

                        <div class="col-12">
                            <label for="docCategoryInput" class="form-label fw-semibold small">
                                Jenis / Kategori Dokumen <span class="text-muted fw-normal">(Opsional)</span>
                            </label>
                            <select id="docCategoryInput" name="category" class="form-select">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="docFileInput" class="form-label fw-semibold small">
                                File Dokumen (PDF) <span class="text-danger" id="docFileRequiredMark">*</span>
                            </label>
                            <input type="file"
                                   id="docFileInput"
                                   name="document_file"
                                   class="form-control"
                                   accept="application/pdf,.pdf"
                                   required>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <small class="text-muted" id="docFileHelpText">
                                    Hanya format PDF (.pdf), ukuran maksimal 20 MB.
                                </small>
                                <small class="fw-semibold text-success d-none" id="docSelectedFileInfo"></small>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="bg-light border rounded-3 p-3 small text-secondary d-flex align-items-center gap-2">
                                <i class="bi bi-info-circle-fill text-success fs-5 flex-shrink-0"></i>
                                <div>
                                    Tanggal &amp; jam entri serta akun pengunggah (<strong>{{ auth()->user()->name }}</strong>) akan disimpan secara otomatis saat dokumen diunggah.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar + Spinner Proses Upload AJAX -->
                    <div id="docUploadProgressWrap" class="mt-4 p-3 rounded-4 border border-success-subtle bg-success-subtle bg-opacity-50 d-none">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="spinner-border spinner-border-sm text-success" role="status" aria-hidden="true"></span>
                                <span class="small fw-semibold text-dark" id="docUploadStatusLabel">Menyiapkan unggahan dokumen...</span>
                            </div>
                            <span class="badge bg-success rounded-pill" id="docUploadPercentBadge">0%</span>
                        </div>
                        <div class="progress rounded-pill" style="height: 10px;">
                            <div id="docUploadProgressBar"
                                 class="progress-bar progress-bar-striped progress-bar-animated bg-success"
                                 role="progressbar"
                                 style="width: 0%;"
                                 aria-valuenow="0"
                                 aria-valuemin="0"
                                 aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" id="docModalCancelBtn" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="docModalSubmitBtn" class="btn btn-sm btn-isnu-primary rounded-pill px-4 fw-bold shadow-sm">
                        <i class="bi bi-cloud-upload-fill me-1"></i>
                        <span id="docModalSubmitText">Simpan &amp; Unggah PDF</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Dokumen (AJAX) -->
<div class="modal fade" id="modalDeleteImportantDoc" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-danger text-white border-0 py-3 px-4">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2 m-0">
                    <i class="bi bi-trash-fill fs-5"></i>
                    <span>Konfirmasi Hapus Dokumen</span>
                </h6>
                <button type="button" id="docDeleteCloseX" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-2 text-dark">
                    Apakah Anda yakin ingin menghapus dokumen <strong id="deleteDocTitle">-</strong>?
                </p>
                <div class="bg-light border rounded-3 p-3 small text-secondary">
                    Nomor Dokumen: <code id="deleteDocNumber" class="text-dark fw-semibold">-</code><br>
                    File PDF yang tersimpan di server juga akan dihapus.
                </div>
            </div>
            <div class="modal-footer bg-light border-0 px-4 py-3">
                <button type="button" id="docDeleteCancelBtn" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="docDeleteConfirmBtn" class="btn btn-sm btn-danger rounded-pill px-4 fw-bold shadow-sm">
                    <i class="bi bi-trash-fill me-1"></i> Ya, Hapus Dokumen
                </button>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Modal Preview PDF Dokumen Penting -->
<div class="modal fade" id="modalPreviewImportantDoc" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-isnu text-white border-0 py-3 px-4">
                <div class="min-w-0 pe-3">
                    <h6 class="modal-title fw-bold text-truncate m-0" id="previewDocTitle">Pratinjau Dokumen PDF</h6>
                    <small class="text-white-50 d-block" id="previewDocNumber"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0 position-relative" style="min-height: 75vh; background-color: #eef2f0;">
                <div id="previewDocLoading" class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-light bg-opacity-75" style="z-index: 5;">
                    <div class="spinner-border text-success mb-2" role="status">
                        <span class="visually-hidden">Memuat...</span>
                    </div>
                    <small class="text-muted fw-semibold">Memuat dokumen PDF...</small>
                </div>
                <iframe id="previewDocIframe" src="about:blank" class="w-100 border-0 d-block" style="height: 75vh; background: #eef2f0;" title="Pratinjau Dokumen PDF"></iframe>
            </div>
            <div class="modal-footer bg-light border-0 px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted"><i class="bi bi-shield-check text-success me-1"></i> Arsip Resmi PC ISNU Kota Surabaya</small>
                <div class="d-flex gap-2">
                    <a id="previewDocNewTabBtn" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Tab Baru
                    </a>
                    <a id="previewDocDownloadBtn" href="#" class="btn btn-sm btn-isnu-primary rounded-pill px-3 fw-semibold">
                        <i class="bi bi-download me-1"></i> Unduh PDF
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const indexUrl = @json(route('admin.important_documents.index'));
        const storeUrl = @json(route('admin.important_documents.store'));
        const csrfToken = @json(csrf_token());

        // 1. Slide-Show Status Notification Helper
        function showSlideStatus(type, title, message, durationMs = 5200) {
            const stack = document.getElementById('docSlideAlertContainer');
            if (!stack) {
                return;
            }

            const palette = {
                success: {
                    bg: '#ffffff',
                    border: '#198754',
                    iconBg: '#dcfce7',
                    iconColor: '#15803d',
                    iconClass: 'bi-check-circle-fill',
                    barColor: '#198754',
                },
                error: {
                    bg: '#ffffff',
                    border: '#dc3545',
                    iconBg: '#fee2e2',
                    iconColor: '#b91c1c',
                    iconClass: 'bi-exclamation-triangle-fill',
                    barColor: '#dc3545',
                },
                info: {
                    bg: '#ffffff',
                    border: '#0d6efd',
                    iconBg: '#dbeafe',
                    iconColor: '#1d4ed8',
                    iconClass: 'bi-info-circle-fill',
                    barColor: '#0d6efd',
                },
            }[type] || {
                bg: '#ffffff',
                border: '#198754',
                iconBg: '#dcfce7',
                iconColor: '#15803d',
                iconClass: 'bi-check-circle-fill',
                barColor: '#198754',
            };

            const toast = document.createElement('div');
            toast.className = 'doc-slide-toast border';
            toast.style.backgroundColor = palette.bg;
            toast.style.borderLeft = '5px solid ' + palette.border;

            toast.innerHTML = `
                <div class="p-3 d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 38px; height: 38px; background: ${palette.iconBg}; color: ${palette.iconColor};">
                        <i class="bi ${palette.iconClass} fs-5"></i>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-bold text-dark small mb-1"></div>
                        <div class="text-secondary small" style="line-height: 1.4;"></div>
                    </div>
                    <button type="button" class="btn-close btn-sm flex-shrink-0" aria-label="Tutup"></button>
                </div>
                <div class="doc-slide-bar" style="background: ${palette.barColor}; animation-duration: ${durationMs}ms;"></div>
            `;

            toast.querySelector('.fw-bold').textContent = title;
            toast.querySelector('.text-secondary').textContent = message;

            const closeToast = () => {
                if (toast.classList.contains('is-hiding')) {
                    return;
                }
                toast.classList.add('is-hiding');
                setTimeout(() => toast.remove(), 340);
            };

            toast.querySelector('.btn-close').addEventListener('click', closeToast);
            stack.prepend(toast);

            setTimeout(closeToast, durationMs);
        }

        function updateStats(stats) {
            if (!stats) {
                return;
            }
            const totalEl = document.getElementById('statTotalDocs');
            const mouEl = document.getElementById('statMouPks');
            const monthEl = document.getElementById('statThisMonth');
            if (totalEl && typeof stats.total !== 'undefined') totalEl.textContent = stats.total;
            if (mouEl && typeof stats.mou_pks !== 'undefined') mouEl.textContent = stats.mou_pks;
            if (monthEl && typeof stats.this_month !== 'undefined') monthEl.textContent = stats.this_month;
        }

        // 2. Live AJAX Search, Filter & Sorting
        const searchInput = document.getElementById('docSearchInput');
        const searchClear = document.getElementById('docSearchClear');
        const categoryFilter = document.getElementById('docCategoryFilter');
        const tableProgress = document.getElementById('docTableProgress');
        const tableContainer = document.getElementById('docTableContainer');

        let currentSort = @json($sort ?? 'uploaded_at');
        let currentDir = @json($dir ?? 'desc');
        let searchTimer = null;
        let activeFetchController = null;

        function buildQueryParams(baseUrl) {
            const url = new URL(baseUrl || indexUrl, window.location.origin);
            const term = searchInput ? searchInput.value.trim() : '';
            const cat = categoryFilter ? categoryFilter.value.trim() : '';
            if (term) {
                url.searchParams.set('search', term);
            } else {
                url.searchParams.delete('search');
            }
            if (cat) {
                url.searchParams.set('category', cat);
            } else {
                url.searchParams.delete('category');
            }
            if (currentSort) {
                url.searchParams.set('sort', currentSort);
            }
            if (currentDir) {
                url.searchParams.set('dir', currentDir);
            }
            return url;
        }

        async function loadDocumentsTable(customUrl = null) {
            if (!tableContainer) {
                return;
            }
            if (activeFetchController) {
                activeFetchController.abort();
            }
            activeFetchController = new AbortController();

            const url = buildQueryParams(customUrl);
            if (tableProgress) {
                tableProgress.classList.remove('d-none');
            }
            tableContainer.style.opacity = '0.55';
            tableContainer.style.transition = 'opacity 150ms ease';

            try {
                const resp = await fetch(url.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                    signal: activeFetchController.signal,
                });
                if (!resp.ok) {
                    throw new Error('Gagal memuat daftar dokumen.');
                }
                tableContainer.innerHTML = await resp.text();
            } catch (err) {
                if (err.name === 'AbortError') {
                    return;
                }
                console.error(err);
            } finally {
                if (activeFetchController && !activeFetchController.signal.aborted) {
                    if (tableProgress) {
                        tableProgress.classList.add('d-none');
                    }
                    tableContainer.style.opacity = '1';
                }
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                const term = searchInput.value.trim();
                if (searchClear) {
                    searchClear.classList.toggle('d-none', term.length === 0);
                }
                if (searchTimer) {
                    clearTimeout(searchTimer);
                }
                if (tableProgress) {
                    tableProgress.classList.remove('d-none');
                }
                searchTimer = setTimeout(() => loadDocumentsTable(), 300);
            });
        }

        if (searchClear) {
            searchClear.addEventListener('click', function () {
                searchInput.value = '';
                searchClear.classList.add('d-none');
                searchInput.focus();
                loadDocumentsTable();
            });
        }

        if (categoryFilter) {
            categoryFilter.addEventListener('change', function () {
                loadDocumentsTable();
            });
        }

        // 3. Preview PDF Modal
        const previewModalEl = document.getElementById('modalPreviewImportantDoc');
        const previewIframe = document.getElementById('previewDocIframe');
        const previewLoading = document.getElementById('previewDocLoading');
        const previewTitle = document.getElementById('previewDocTitle');
        const previewNumber = document.getElementById('previewDocNumber');
        const previewNewTab = document.getElementById('previewDocNewTabBtn');
        const previewDownload = document.getElementById('previewDocDownloadBtn');
        const previewModal = previewModalEl ? bootstrap.Modal.getOrCreateInstance(previewModalEl) : null;

        if (previewIframe && previewLoading) {
            previewIframe.addEventListener('load', function () {
                if (previewIframe.src && previewIframe.src !== 'about:blank') {
                    previewLoading.classList.add('d-none');
                }
            });
        }
        if (previewModalEl) {
            previewModalEl.addEventListener('hidden.bs.modal', function () {
                if (previewIframe) previewIframe.src = 'about:blank';
                if (previewLoading) previewLoading.classList.remove('d-none');
            });
        }

        // 4. Upload / Edit Dokumen via XMLHttpRequest AJAX (real progress bar + spinner + disabled buttons)
        const docModalEl = document.getElementById('modalImportantDocument');
        const docModal = docModalEl ? bootstrap.Modal.getOrCreateInstance(docModalEl) : null;
        const docForm = document.getElementById('importantDocumentForm');
        const docFormMethod = document.getElementById('docFormMethod');
        const docModalTitleText = document.getElementById('docModalTitleText');
        const docTitleInput = document.getElementById('docTitleInput');
        const docNumberInput = document.getElementById('docNumberInput');
        const docIssuedDateInput = document.getElementById('docIssuedDateInput');
        const docCategoryInput = document.getElementById('docCategoryInput');
        const docFileInput = document.getElementById('docFileInput');
        const docFileRequiredMark = document.getElementById('docFileRequiredMark');
        const docFileHelpText = document.getElementById('docFileHelpText');
        const docSelectedFileInfo = document.getElementById('docSelectedFileInfo');
        const docFormErrorAlert = document.getElementById('docFormErrorAlert');
        const docUploadProgressWrap = document.getElementById('docUploadProgressWrap');
        const docUploadProgressBar = document.getElementById('docUploadProgressBar');
        const docUploadPercentBadge = document.getElementById('docUploadPercentBadge');
        const docUploadStatusLabel = document.getElementById('docUploadStatusLabel');
        const docModalSubmitBtn = document.getElementById('docModalSubmitBtn');
        const docModalSubmitText = document.getElementById('docModalSubmitText');
        const docModalCancelBtn = document.getElementById('docModalCancelBtn');
        const docModalCloseX = document.getElementById('docModalCloseX');

        let currentActionUrl = storeUrl;
        let isEditMode = false;

        function resetUploadProgress() {
            if (docUploadProgressWrap) docUploadProgressWrap.classList.add('d-none');
            if (docUploadProgressBar) {
                docUploadProgressBar.style.width = '0%';
                docUploadProgressBar.setAttribute('aria-valuenow', '0');
            }
            if (docUploadPercentBadge) docUploadPercentBadge.textContent = '0%';
            if (docUploadStatusLabel) docUploadStatusLabel.textContent = 'Menyiapkan unggahan dokumen...';
        }

        function setUploadingState(uploading) {
            if (docModalSubmitBtn) {
                docModalSubmitBtn.disabled = uploading;
                if (uploading) {
                    docModalSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Mengunggah...';
                } else {
                    const label = isEditMode ? 'Simpan Perubahan' : 'Simpan & Unggah PDF';
                    docModalSubmitBtn.innerHTML = '<i class="bi bi-cloud-upload-fill me-1"></i> ' + label;
                }
            }
            if (docModalCancelBtn) docModalCancelBtn.disabled = uploading;
            if (docModalCloseX) docModalCloseX.disabled = uploading;
            if (docFileInput) docFileInput.disabled = uploading;
        }

        function resetDocFormForCreate() {
            if (!docForm) return;
            isEditMode = false;
            currentActionUrl = storeUrl;
            docForm.reset();
            docFormMethod.value = 'POST';
            docModalTitleText.textContent = 'Unggah Dokumen Penting ISNU';
            docFileInput.required = true;
            docFileRequiredMark.classList.remove('d-none');
            docFileHelpText.textContent = 'Hanya format PDF (.pdf), ukuran maksimal 20 MB.';
            docSelectedFileInfo.classList.add('d-none');
            docFormErrorAlert.classList.add('d-none');
            resetUploadProgress();
            setUploadingState(false);
        }

        const btnOpenAdd = document.getElementById('btnOpenAddDocModal');
        if (btnOpenAdd && docModal) {
            btnOpenAdd.addEventListener('click', function () {
                resetDocFormForCreate();
                docModal.show();
            });
        }

        if (docFileInput) {
            docFileInput.addEventListener('change', function () {
                const file = docFileInput.files && docFileInput.files[0];
                if (!file) {
                    docSelectedFileInfo.classList.add('d-none');
                    return;
                }
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                docSelectedFileInfo.textContent = file.name + ' (' + sizeMb + ' MB)';
                docSelectedFileInfo.classList.remove('d-none');

                if (file.type && file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
                    docFormErrorAlert.textContent = 'File yang dipilih harus berformat PDF (.pdf).';
                    docFormErrorAlert.classList.remove('d-none');
                } else {
                    docFormErrorAlert.classList.add('d-none');
                }
            });
        }

        if (docForm) {
            docForm.addEventListener('submit', function (e) {
                e.preventDefault();
                docFormErrorAlert.classList.add('d-none');

                const file = docFileInput.files && docFileInput.files[0];
                if (!isEditMode && !file) {
                    docFormErrorAlert.textContent = 'Silakan pilih file dokumen dalam format PDF.';
                    docFormErrorAlert.classList.remove('d-none');
                    return;
                }
                if (file && file.type && file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
                    docFormErrorAlert.textContent = 'File yang diunggah wajib berformat PDF (.pdf).';
                    docFormErrorAlert.classList.remove('d-none');
                    return;
                }

                const formData = new FormData(docForm);
                const submitUrl = buildQueryParams(currentActionUrl);

                setUploadingState(true);
                docUploadProgressWrap.classList.remove('d-none');
                docUploadStatusLabel.textContent = 'Mengunggah file PDF...';

                const xhr = new XMLHttpRequest();
                xhr.open('POST', submitUrl.toString(), true);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);

                xhr.upload.addEventListener('progress', function (evt) {
                    if (evt.lengthComputable) {
                        const pct = Math.min(99, Math.round((evt.loaded / evt.total) * 100));
                        docUploadProgressBar.style.width = pct + '%';
                        docUploadProgressBar.setAttribute('aria-valuenow', String(pct));
                        docUploadPercentBadge.textContent = pct + '%';
                        docUploadStatusLabel.textContent = pct < 99
                            ? 'Mengunggah file PDF (' + pct + '%)...'
                            : 'Memproses & menyimpan dokumen di server...';
                    }
                });

                xhr.addEventListener('load', function () {
                    let data = {};
                    try {
                        data = JSON.parse(xhr.responseText || '{}');
                    } catch (parseErr) {
                        data = {};
                    }

                    if (xhr.status >= 200 && xhr.status < 300 && data.success) {
                        docUploadProgressBar.style.width = '100%';
                        docUploadProgressBar.setAttribute('aria-valuenow', '100');
                        docUploadPercentBadge.textContent = '100%';
                        docUploadStatusLabel.textContent = 'Upload selesai!';

                        if (data.table_html && tableContainer) {
                            tableContainer.innerHTML = data.table_html;
                        }
                        if (data.stats) {
                            updateStats(data.stats);
                        }

                        setTimeout(function () {
                            setUploadingState(false);
                            resetUploadProgress();
                            if (docModal) docModal.hide();
                            showSlideStatus(
                                'success',
                                isEditMode ? 'Dokumen Berhasil Diperbarui' : 'Upload Dokumen Berhasil',
                                data.message || 'Dokumen penting berhasil disimpan.'
                            );
                        }, 250);
                        return;
                    }

                    setUploadingState(false);
                    resetUploadProgress();

                    let errorMsg = data.message || 'Gagal mengunggah dokumen. Periksa kembali isian dan file PDF Anda.';
                    if (data.errors) {
                        const firstErrors = Object.values(data.errors).flat();
                        if (firstErrors.length > 0) {
                            errorMsg = firstErrors.join(' ');
                        }
                    }

                    docFormErrorAlert.textContent = errorMsg;
                    docFormErrorAlert.classList.remove('d-none');
                    showSlideStatus('error', 'Upload Dokumen Gagal', errorMsg, 6500);
                });

                xhr.addEventListener('error', function () {
                    setUploadingState(false);
                    resetUploadProgress();
                    const netErr = 'Koneksi terputus saat mengunggah dokumen. Silakan coba lagi.';
                    docFormErrorAlert.textContent = netErr;
                    docFormErrorAlert.classList.remove('d-none');
                    showSlideStatus('error', 'Upload Dokumen Gagal', netErr, 6500);
                });

                xhr.send(formData);
            });
        }

        // 5. Delete Confirmation Modal (AJAX)
        const deleteModalEl = document.getElementById('modalDeleteImportantDoc');
        const deleteModal = deleteModalEl ? bootstrap.Modal.getOrCreateInstance(deleteModalEl) : null;
        const deleteDocTitle = document.getElementById('deleteDocTitle');
        const deleteDocNumber = document.getElementById('deleteDocNumber');
        const deleteConfirmBtn = document.getElementById('docDeleteConfirmBtn');
        const deleteCancelBtn = document.getElementById('docDeleteCancelBtn');
        const deleteCloseX = document.getElementById('docDeleteCloseX');
        let pendingDeleteUrl = '';

        if (deleteConfirmBtn) {
            deleteConfirmBtn.addEventListener('click', async function () {
                if (!pendingDeleteUrl) {
                    return;
                }
                deleteConfirmBtn.disabled = true;
                if (deleteCancelBtn) deleteCancelBtn.disabled = true;
                if (deleteCloseX) deleteCloseX.disabled = true;
                deleteConfirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menghapus...';

                try {
                    const url = buildQueryParams(pendingDeleteUrl);
                    const resp = await fetch(url.toString(), {
                        method: 'DELETE',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                    const data = await resp.json();
                    if (!resp.ok || !data.success) {
                        throw new Error(data.message || 'Gagal menghapus dokumen.');
                    }

                    if (data.table_html && tableContainer) {
                        tableContainer.innerHTML = data.table_html;
                    }
                    if (data.stats) {
                        updateStats(data.stats);
                    }
                    if (deleteModal) deleteModal.hide();
                    showSlideStatus('success', 'Dokumen Dihapus', data.message || 'Dokumen berhasil dihapus.');
                } catch (err) {
                    showSlideStatus('error', 'Gagal Menghapus Dokumen', err.message || 'Terjadi kesalahan saat menghapus dokumen.');
                } finally {
                    deleteConfirmBtn.disabled = false;
                    if (deleteCancelBtn) deleteCancelBtn.disabled = false;
                    if (deleteCloseX) deleteCloseX.disabled = false;
                    deleteConfirmBtn.innerHTML = '<i class="bi bi-trash-fill me-1"></i> Ya, Hapus Dokumen';
                }
            });
        }

        // 6. Delegated Table Events (Sorting, Pagination, Preview, Edit, Delete)
        if (tableContainer) {
            tableContainer.addEventListener('click', function (e) {
                const sortLink = e.target.closest('a.doc-sortable-col');
                if (sortLink) {
                    e.preventDefault();
                    currentSort = sortLink.getAttribute('data-sort') || 'uploaded_at';
                    currentDir = sortLink.getAttribute('data-dir') || 'desc';
                    loadDocumentsTable();
                    return;
                }

                const pageLink = e.target.closest('.pagination a');
                if (pageLink && pageLink.href) {
                    e.preventDefault();
                    loadDocumentsTable(pageLink.href);
                    return;
                }

                const previewBtn = e.target.closest('.btn-preview-doc');
                if (previewBtn && previewModal) {
                    e.preventDefault();
                    const pUrl = previewBtn.getAttribute('data-preview-url');
                    const dUrl = previewBtn.getAttribute('data-download-url');
                    if (previewTitle) previewTitle.textContent = previewBtn.getAttribute('data-doc-title') || 'Pratinjau Dokumen PDF';
                    if (previewNumber) previewNumber.textContent = 'Nomor: ' + (previewBtn.getAttribute('data-doc-number') || '-');
                    if (previewNewTab) previewNewTab.href = pUrl || '#';
                    if (previewDownload) previewDownload.href = dUrl || '#';
                    if (previewLoading) previewLoading.classList.remove('d-none');
                    if (previewIframe && pUrl) {
                        previewIframe.src = pUrl + (pUrl.includes('?') ? '&' : '?') + '_t=' + Date.now();
                    }
                    previewModal.show();
                    return;
                }

                const editBtn = e.target.closest('.btn-edit-doc');
                if (editBtn && docModal && docForm) {
                    e.preventDefault();
                    isEditMode = true;
                    currentActionUrl = editBtn.getAttribute('data-update-url') || storeUrl;
                    docForm.reset();
                    docFormMethod.value = 'PUT';
                    docModalTitleText.textContent = 'Edit Dokumen Penting ISNU';
                    docTitleInput.value = editBtn.getAttribute('data-title') || '';
                    docNumberInput.value = editBtn.getAttribute('data-document-number') || '';
                    docIssuedDateInput.value = editBtn.getAttribute('data-issued-date') || '';
                    const cat = editBtn.getAttribute('data-category') || '';
                    if (cat && Array.from(docCategoryInput.options).some((opt) => opt.value === cat)) {
                        docCategoryInput.value = cat;
                    }
                    docFileInput.required = false;
                    docFileRequiredMark.classList.add('d-none');
                    const existingFile = editBtn.getAttribute('data-filename') || '';
                    docFileHelpText.textContent = existingFile
                        ? 'Biarkan kosong jika tidak ingin mengganti file saat ini (' + existingFile + ').'
                        : 'Biarkan kosong jika tidak ingin mengganti file PDF saat ini.';
                    docSelectedFileInfo.classList.add('d-none');
                    docFormErrorAlert.classList.add('d-none');
                    resetUploadProgress();
                    setUploadingState(false);
                    docModal.show();
                    return;
                }

                const delBtn = e.target.closest('.btn-delete-doc');
                if (delBtn && deleteModal) {
                    e.preventDefault();
                    pendingDeleteUrl = delBtn.getAttribute('data-delete-url') || '';
                    if (deleteDocTitle) deleteDocTitle.textContent = delBtn.getAttribute('data-doc-title') || '-';
                    if (deleteDocNumber) deleteDocNumber.textContent = delBtn.getAttribute('data-doc-number') || '-';
                    deleteModal.show();
                }
            });
        }
    });
</script>
@endpush
