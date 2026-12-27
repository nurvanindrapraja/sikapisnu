@extends('layouts.admin')

@section('title', 'Manajemen Produk Toko Merchandise - Admin PCNU')

@section('styles')
<style>
    .tox-tinymce {
        border-radius: 0.75rem !important;
        border-color: #dee2e6 !important;
    }
    .tox-tinymce:focus-within {
        border-color: #006837 !important;
        box-shadow: 0 0 0 0.2rem rgba(0, 104, 55, 0.15) !important;
    }
    .product-thumb-tile {
        width: 104px;
        height: 104px;
        position: relative;
        border-radius: 0.75rem;
        border: 1px solid #dee2e6;
        background: #f8fafc;
        overflow: hidden;
        flex-shrink: 0;
    }
    .product-thumb-tile img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Manajemen Produk Toko</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-0">Manajemen Produk & Merchandise ISNU</h4>
            <p class="text-muted small mb-0">Dikelola oleh Admin PCNU untuk penyediaan seragam, batik, kaos, pin, buku, dan cinderamata resmi.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <a href="{{ route('store.index') }}" target="_blank" class="btn btn-outline-success rounded-pill px-3 shadow-sm d-inline-flex align-items-center justify-content-center btn-mobile-icon" title="Buka Toko Publik" aria-label="Buka Toko Publik">
                <i class="bi bi-box-arrow-up-right"></i>
                <span class="d-none d-md-inline ms-1">Buka Toko Publik</span>
            </a>
            <button type="button"
                    class="btn btn-isnu-primary rounded-pill px-3 shadow-sm d-inline-flex align-items-center justify-content-center btn-mobile-icon"
                    data-bs-toggle="modal"
                    data-bs-target="#modalCreateProduct"
                    title="Tambah Produk Baru"
                    aria-label="Tambah Produk Baru">
                <i class="bi bi-plus-circle-fill"></i>
                <span class="d-none d-md-inline ms-1">Tambah Produk Baru</span>
            </button>
        </div>
    </div>

    <!-- Alert Messages (Toast Container & Regular Alert) -->
    <div id="ajaxAlertContainer"></div>
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Top Loading Bar -->
    <div id="productLoadingBar" class="progress rounded-pill mb-3" style="height: 4px; display: none;">
        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 100%"></div>
    </div>

    <!-- Filters & Search Form -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form id="filterProductForm" action="{{ route('admin.products.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-5 col-lg-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="searchInput" name="search" class="form-control bg-light border-start-0" placeholder="Ketik nama barang untuk mencari..." value="{{ request('search') }}">
                    </div>
                </div>

                <div class="col-6 col-md-3 col-lg-3">
                    <select id="categorySelect" name="category" class="form-select form-select-sm">
                        <option value="all">Semua Kategori</option>
                        @foreach($categories as $key => $name)
                            @if($key !== 'all')
                                <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>{{ $name }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2 col-lg-2">
                    <select id="statusSelect" name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div class="col-12 col-md-2 col-lg-3 text-md-end d-flex align-items-center justify-content-md-end gap-2">
                    <div id="tableSpinner" class="spinner-border spinner-border-sm text-success" style="display: none;" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <button type="submit" class="btn btn-sm btn-dark rounded-pill px-3">Filter</button>
                    <button type="button" id="btnResetFilter" class="btn btn-sm btn-outline-secondary rounded-pill px-2">Reset</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Products Table Card -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden position-relative">
        <div id="tableLoadingOverlay" class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-white bg-opacity-75 z-2" style="display: none !important;">
            <div class="spinner-border text-success mb-2" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <small class="text-muted fw-semibold">Memuat data produk...</small>
        </div>

        <div class="card-body p-0" id="productTableContainer">
            @include('admin.products.partials.table', ['products' => $products])
        </div>
    </div>
</div>

<!-- Modal Tambah Produk Baru -->
<div class="modal fade" id="modalCreateProduct" tabindex="-1" aria-labelledby="modalCreateProductLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold text-dark" id="modalCreateProductLabel">
                    <i class="bi bi-plus-circle-fill text-success me-2"></i> Tambah Produk Merchandise Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formCreateProduct" action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4" style="max-height: calc(100vh - 180px); overflow-y: auto;">
                    <div id="createProductErrors" class="alert alert-danger rounded-3 d-none mb-3 py-2 small"></div>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="create_name" class="form-label fw-bold small text-dark">Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" id="create_name" name="name" class="form-control rounded-3" placeholder="Contoh: Jas Resmi ISNU Standar Nasional" required>
                        </div>

                        <div class="col-md-4">
                            <label for="create_category" class="form-label fw-bold small text-dark">Kategori <span class="text-danger">*</span></label>
                            <select id="create_category" name="category" class="form-select rounded-3" required>
                                <option value="">-- Pilih Kategori --</option>
                                @foreach($categories as $key => $name)
                                    @if($key !== 'all')
                                        <option value="{{ $key }}">{{ $name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="create_price" class="form-label fw-bold small text-dark">Harga (Rp) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">Rp</span>
                                <input type="number" id="create_price" name="price" class="form-control" min="0" step="1000" placeholder="150000" required>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label for="create_stock" class="form-label fw-bold small text-dark">Jumlah Stok <span class="text-danger">*</span></label>
                            <input type="number" id="create_stock" name="stock" class="form-control rounded-3" value="10" min="0" required>
                        </div>

                        <div class="col-md-4">
                            <label for="create_weight" class="form-label fw-bold small text-dark">Perkiraan Berat</label>
                            <div class="input-group">
                                <input type="number" id="create_weight" name="weight_grams" class="form-control" value="250" min="0">
                                <span class="input-group-text bg-light">gram</span>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="create_images" class="form-label fw-bold small text-dark">
                                Foto Produk Merchandise <span class="text-muted fw-normal">(Bisa pilih lebih dari 1 gambar)</span>
                            </label>
                            <input type="file" id="create_images" name="images[]" class="form-control rounded-3" accept="image/*" multiple>
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                Format: JPG, PNG, WEBP (maksimal 5MB per foto, hingga 10 foto). Foto pertama akan dijadikan gambar utama katalog.
                            </small>

                            <!-- Live Multi-Image Preview Grid -->
                            <div id="createImagePreviewContainer" class="mt-2 d-none">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted fw-semibold">Preview Foto Terpilih (<span id="createImageCount">0</span>):</small>
                                    <button type="button" id="btnClearCreateImages" class="btn btn-link btn-sm text-danger p-0 text-decoration-none small">Hapus semua foto</button>
                                </div>
                                <div id="createImagePreviewGrid" class="d-flex flex-wrap gap-2"></div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="create_description" class="form-label fw-bold small text-dark">
                                Deskripsi &amp; Rincian Produk <span class="text-muted fw-normal">(Editor HTML)</span>
                            </label>
                            <textarea id="create_description" name="description" class="form-control rounded-3 product-description-editor" rows="6" placeholder="Tuliskan spesifikasi bahan, tabel ukuran yang tersedia, makna logo, dll..."></textarea>
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                Mendukung pemformatan teks, daftar bernomor/bullet, tautan, serta tabel ukuran produk.
                            </small>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" id="create_is_active" name="is_active" value="1" checked>
                                <label class="form-check-label fw-bold small text-dark" for="create_is_active">Aktifkan produk di katalog toko publik</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top py-3 px-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitCreateProduct" class="btn btn-isnu-primary rounded-pill px-4 fw-bold">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        <i class="bi bi-save me-1"></i> Simpan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Produk -->
<div class="modal fade" id="modalEditProduct" tabindex="-1" aria-labelledby="modalEditProductLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold text-dark" id="modalEditProductLabel">
                    <i class="bi bi-pencil-square text-primary me-2"></i> Edit Data Produk Merchandise
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formEditProduct" action="" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body p-4 position-relative" style="max-height: calc(100vh - 180px); overflow-y: auto;">
                    <div id="editLoadingOverlay" class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-white bg-opacity-75 z-2" style="display: none !important;">
                        <div class="spinner-border text-primary mb-2" role="status"></div>
                        <small class="text-muted fw-semibold">Memuat data produk...</small>
                    </div>

                    <div id="editProductErrors" class="alert alert-danger rounded-3 d-none mb-3 py-2 small"></div>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="edit_name" class="form-label fw-bold small text-dark">Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" id="edit_name" name="name" class="form-control rounded-3" required>
                        </div>

                        <div class="col-md-4">
                            <label for="edit_category" class="form-label fw-bold small text-dark">Kategori <span class="text-danger">*</span></label>
                            <select id="edit_category" name="category" class="form-select rounded-3" required>
                                @foreach($categories as $key => $name)
                                    @if($key !== 'all')
                                        <option value="{{ $key }}">{{ $name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="edit_price" class="form-label fw-bold small text-dark">Harga (Rp) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">Rp</span>
                                <input type="number" id="edit_price" name="price" class="form-control" min="0" step="1000" required>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label for="edit_stock" class="form-label fw-bold small text-dark">Jumlah Stok <span class="text-danger">*</span></label>
                            <input type="number" id="edit_stock" name="stock" class="form-control rounded-3" min="0" required>
                        </div>

                        <div class="col-md-4">
                            <label for="edit_weight" class="form-label fw-bold small text-dark">Perkiraan Berat</label>
                            <div class="input-group">
                                <input type="number" id="edit_weight" name="weight_grams" class="form-control" min="0">
                                <span class="input-group-text bg-light">gram</span>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="edit_images" class="form-label fw-bold small text-dark">
                                Tambah Foto Produk (Opsional &mdash; Bisa Lebih dari 1 Gambar)
                            </label>
                            <input type="file" id="edit_images" name="images[]" class="form-control rounded-3" accept="image/*" multiple>
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                Format: JPG, PNG, WEBP (maksimal 5MB per foto, total maksimal 10 foto). Klik tanda silang (×) pada foto lama untuk menghapusnya.
                            </small>

                            <!-- Existing Saved Gallery Preview -->
                            <div id="editExistingGalleryContainer" class="mt-2 d-none">
                                <small class="text-muted fw-semibold d-block mb-1">Foto Tersimpan Saat Ini:</small>
                                <div id="editExistingGalleryGrid" class="d-flex flex-wrap gap-2"></div>
                            </div>

                            <!-- Newly Selected Images Preview -->
                            <div id="editNewImagePreviewContainer" class="mt-2 d-none">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-success fw-semibold">Foto Baru yang Akan Ditambahkan (<span id="editNewImageCount">0</span>):</small>
                                    <button type="button" id="btnClearEditNewImages" class="btn btn-link btn-sm text-danger p-0 text-decoration-none small">Batalkan semua foto baru</button>
                                </div>
                                <div id="editNewImagePreviewGrid" class="d-flex flex-wrap gap-2"></div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="edit_description" class="form-label fw-bold small text-dark">
                                Deskripsi &amp; Rincian Produk <span class="text-muted fw-normal">(Editor HTML)</span>
                            </label>
                            <textarea id="edit_description" name="description" class="form-control rounded-3 product-description-editor" rows="6"></textarea>
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                Mendukung pemformatan teks, daftar bernomor/bullet, tautan, serta tabel ukuran produk.
                            </small>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active" value="1">
                                <label class="form-check-label fw-bold small text-dark" for="edit_is_active">Aktifkan produk di katalog toko publik</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top py-3 px-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitEditProduct" class="btn btn-primary rounded-pill px-4 fw-bold">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        <i class="bi bi-save me-1"></i> Perbarui Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Produk (Menggantikan confirm()) -->
<div class="modal fade" id="modalConfirmDeleteProduct" tabindex="-1" aria-labelledby="modalConfirmDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-body p-4 text-center">
                <div class="rounded-circle bg-danger-subtle text-danger mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                    <i class="bi bi-trash fs-3"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2">Hapus Produk?</h5>
                <p class="text-secondary small mb-3">
                    Apakah Anda yakin ingin menghapus produk <strong id="deleteProductName" class="text-dark"></strong> dari katalog? Tindakan ini dapat dibatalkan melalui admin.
                </p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-light rounded-pill px-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="button" id="btnExecuteDeleteProduct" class="btn btn-danger rounded-pill px-4 fw-bold">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js" referrerpolicy="origin"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Izinkan interaksi dialog TinyMCE (Link, Table, Source Code) di dalam Bootstrap 5 Modal
    document.addEventListener('focusin', function (e) {
        if (e.target.closest('.tox-tinymce, .tox-tinymce-aux, .moxman-window, .tam-assetmanager-root') !== null) {
            e.stopImmediatePropagation();
        }
    });

    function initProductEditor(textareaId, initialContent = null) {
        if (!textareaId || typeof window.tinymce === 'undefined') {
            return;
        }
        const textarea = document.getElementById(textareaId);
        if (!textarea) {
            return;
        }
        const existing = window.tinymce.get(textareaId);
        if (existing) {
            if (initialContent !== null) {
                existing.setContent(initialContent);
                existing.save();
            }
            return;
        }
        if (initialContent !== null) {
            textarea.value = initialContent;
        }
        window.tinymce.init({
            selector: '#' + CSS.escape(textareaId),
            license_key: 'gpl',
            menubar: false,
            branding: false,
            promotion: false,
            height: 280,
            min_height: 220,
            plugins: 'lists link table code wordcount',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table link | removeformat | code',
            toolbar_mode: 'sliding',
            statusbar: true,
            resize: true,
            content_style: 'body { font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 14px; line-height: 1.65; color: #212529; } p { margin: 0 0 0.6rem; } ul, ol { padding-left: 1.4rem; margin: 0 0 0.6rem; } table { border-collapse: collapse; width: 100%; } table td, table th { border: 1px solid #ced4da; padding: 6px 8px; }',
            setup: function (editor) {
                editor.on('init', function () {
                    if (initialContent !== null) {
                        editor.setContent(initialContent);
                        editor.save();
                    }
                });
                editor.on('change keyup blur', function () {
                    editor.save();
                });
            }
        });
    }

    function setProductEditorContent(textareaId, html) {
        const textarea = document.getElementById(textareaId);
        if (textarea) {
            textarea.value = html || '';
        }
        if (typeof window.tinymce !== 'undefined') {
            const ed = window.tinymce.get(textareaId);
            if (ed) {
                ed.setContent(html || '');
                ed.save();
                return;
            }
        }
        initProductEditor(textareaId, html || '');
    }

    function syncProductEditor(textareaId) {
        if (typeof window.tinymce !== 'undefined') {
            const ed = window.tinymce.get(textareaId);
            if (ed) {
                ed.save();
            }
        }
    }

    function destroyProductEditor(textareaId) {
        if (typeof window.tinymce !== 'undefined') {
            const ed = window.tinymce.get(textareaId);
            if (ed) {
                ed.remove();
            }
        }
    }

    const filterForm = document.getElementById('filterProductForm');
    const searchInput = document.getElementById('searchInput');
    const categorySelect = document.getElementById('categorySelect');
    const statusSelect = document.getElementById('statusSelect');
    const btnReset = document.getElementById('btnResetFilter');
    const tableContainer = document.getElementById('productTableContainer');
    const tableSpinner = document.getElementById('tableSpinner');
    const loadingOverlay = document.getElementById('tableLoadingOverlay');
    const loadingBar = document.getElementById('productLoadingBar');
    const alertContainer = document.getElementById('ajaxAlertContainer');

    // Helper: Tampilkan Notifikasi Toast
    function showNotification(message, type = 'success') {
        const icon = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4 toast-slide-in" role="alert">
                <i class="bi ${icon} me-2"></i> ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        alertContainer.innerHTML = alertHtml;
        setTimeout(() => {
            const el = alertContainer.querySelector('.alert');
            if (el) {
                bootstrap.Alert.getOrCreateInstance(el).close();
            }
        }, 5000);
    }

    // Helper: Show/Hide Loading
    function setLoading(isLoading) {
        if (isLoading) {
            loadingBar.style.display = 'block';
            tableSpinner.style.display = 'inline-block';
            if (loadingOverlay) loadingOverlay.style.setProperty('display', 'flex', 'important');
        } else {
            loadingBar.style.display = 'none';
            tableSpinner.style.display = 'none';
            if (loadingOverlay) loadingOverlay.style.setProperty('display', 'none', 'important');
        }
    }

    // AJAX: Fetch Data Produk & Render Table
    let debounceTimer = null;
    function fetchProducts(url = null) {
        setLoading(true);
        const targetUrl = url || (filterForm.action + '?' + new URLSearchParams(new FormData(filterForm)).toString());

        fetch(targetUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('Gagal memuat data produk.');
            return response.json();
        })
        .then(data => {
            if (data.html !== undefined) {
                tableContainer.innerHTML = data.html;
                bindDynamicEvents();
            }
        })
        .catch(err => {
            console.error(err);
            showNotification(err.message || 'Terjadi kesalahan jaringan.', 'danger');
        })
        .finally(() => {
            setLoading(false);
        });
    }

    // Filter Listeners
    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            fetchProducts();
        }, 400);
    });

    categorySelect.addEventListener('change', () => fetchProducts());
    statusSelect.addEventListener('change', () => fetchProducts());

    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        fetchProducts();
    });

    btnReset.addEventListener('click', function() {
        searchInput.value = '';
        categorySelect.value = 'all';
        statusSelect.value = '';
        fetchProducts();
    });

    // Delegasi pagination link via AJAX
    function bindDynamicEvents() {
        // Pagination link click
        tableContainer.querySelectorAll('.ajax-pagination a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                fetchProducts(this.href);
            });
        });

        // Toggle Status Button
        tableContainer.querySelectorAll('.btn-toggle-status').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const url = this.getAttribute('data-url');
                const btnText = this.querySelector('.btn-text');
                const originalText = btnText.textContent;

                this.disabled = true;
                btnText.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';

                fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        tableContainer.querySelectorAll(`.btn-toggle-status[data-id="${id}"]`).forEach(targetBtn => {
                            const targetText = targetBtn.querySelector('.btn-text');
                            if (targetText) targetText.textContent = data.label;
                            targetBtn.className = `btn btn-sm rounded-pill px-2 py-0 fw-semibold btn-toggle-status flex-shrink-0 ${data.badge_class}`;
                        });
                        showNotification(data.message, 'success');
                    } else {
                        btnText.textContent = originalText;
                        showNotification(data.message || 'Gagal mengubah status.', 'danger');
                    }
                })
                .catch(err => {
                    console.error(err);
                    btnText.textContent = originalText;
                    showNotification('Terjadi kesalahan saat mengubah status produk.', 'danger');
                })
                .finally(() => {
                    this.disabled = false;
                });
            });
        });

        // Edit Button Click (Open Edit Modal & Fetch Data)
        tableContainer.querySelectorAll('.btn-edit-product').forEach(btn => {
            btn.addEventListener('click', function() {
                const url = this.getAttribute('data-url');
                const updateUrl = this.getAttribute('data-update-url');
                const modalEl = document.getElementById('modalEditProduct');
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                const editOverlay = document.getElementById('editLoadingOverlay');
                const editForm = document.getElementById('formEditProduct');
                const editErrors = document.getElementById('editProductErrors');

                const currentToken = ++editFetchToken;
                editForm.reset();
                resetEditImageState();
                editErrors.classList.add('d-none');
                editErrors.innerHTML = '';
                editForm.action = updateUrl;
                editOverlay.style.setProperty('display', 'flex', 'important');
                modal.show();

                fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (currentToken !== editFetchToken) {
                        return;
                    }
                    if (data.success && data.product) {
                        const p = data.product;
                        document.getElementById('edit_name').value = p.name || '';
                        document.getElementById('edit_category').value = p.category || '';
                        document.getElementById('edit_price').value = p.price || 0;
                        document.getElementById('edit_stock').value = p.stock || 0;
                        document.getElementById('edit_weight').value = p.weight_grams || 250;
                        setProductEditorContent('edit_description', p.description || '');
                        document.getElementById('edit_is_active').checked = !!p.is_active;

                        // Pastikan input file selalu kosong & preview menampilkan seluruh galeri foto produk yang dipilih
                        editImagesInput.value = '';
                        editNewFiles = [];
                        editRemovedImagePaths = [];
                        editExistingGallery = Array.isArray(p.gallery_images) ? p.gallery_images.slice() : [];
                        renderEditExistingGallery();
                        renderEditNewFilesPreview();
                    }
                })
                .catch(err => {
                    console.error(err);
                    showNotification('Gagal memuat rincian data produk.', 'danger');
                })
                .finally(() => {
                    if (currentToken === editFetchToken) {
                        editOverlay.style.setProperty('display', 'none', 'important');
                    }
                });
            });
        });

        // Delete Button Click (Open Confirm Modal)
        tableContainer.querySelectorAll('.btn-delete-product').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                const url = this.getAttribute('data-url');

                document.getElementById('deleteProductName').textContent = `"${name}"`;
                const btnConfirm = document.getElementById('btnExecuteDeleteProduct');
                btnConfirm.setAttribute('data-url', url);
                btnConfirm.setAttribute('data-id', id);

                const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmDeleteProduct'));
                modal.show();
            });
        });
    }

    // Modal Create Multi-Image Queue & Preview
    const createImagesInput = document.getElementById('create_images');
    const createImagePreviewContainer = document.getElementById('createImagePreviewContainer');
    const createImagePreviewGrid = document.getElementById('createImagePreviewGrid');
    const createImageCount = document.getElementById('createImageCount');
    const btnClearCreateImages = document.getElementById('btnClearCreateImages');
    let createSelectedFiles = [];

    function renderCreateImagesPreview() {
        createImagePreviewGrid.innerHTML = '';
        createImageCount.textContent = String(createSelectedFiles.length);

        if (createSelectedFiles.length === 0) {
            createImagePreviewContainer.classList.add('d-none');
            return;
        }

        createImagePreviewContainer.classList.remove('d-none');
        createSelectedFiles.forEach((file, idx) => {
            const tile = document.createElement('div');
            tile.className = 'product-thumb-tile';

            const img = document.createElement('img');
            img.alt = file.name;
            const objectUrl = URL.createObjectURL(file);
            img.src = objectUrl;
            img.onload = () => URL.revokeObjectURL(objectUrl);
            tile.appendChild(img);

            if (idx === 0) {
                const badge = document.createElement('span');
                badge.className = 'badge bg-success position-absolute bottom-0 start-0 m-1';
                badge.style.fontSize = '0.62rem';
                badge.textContent = 'Utama';
                tile.appendChild(badge);
            }

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-sm btn-danger position-absolute top-0 end-0 m-1 rounded-circle p-0 d-flex align-items-center justify-content-center';
            removeBtn.style.width = '22px';
            removeBtn.style.height = '22px';
            removeBtn.title = 'Hapus foto ini';
            removeBtn.innerHTML = '<i class="bi bi-x"></i>';
            removeBtn.addEventListener('click', () => {
                createSelectedFiles.splice(idx, 1);
                renderCreateImagesPreview();
            });
            tile.appendChild(removeBtn);

            createImagePreviewGrid.appendChild(tile);
        });
    }

    function resetCreateImagesState() {
        createSelectedFiles = [];
        createImagesInput.value = '';
        renderCreateImagesPreview();
    }

    createImagesInput.addEventListener('change', function() {
        if (this.files && this.files.length > 0) {
            const incoming = Array.from(this.files);
            for (const f of incoming) {
                if (createSelectedFiles.length < 10) {
                    createSelectedFiles.push(f);
                }
            }
            this.value = '';
            renderCreateImagesPreview();
        }
    });

    btnClearCreateImages.addEventListener('click', function() {
        resetCreateImagesState();
    });

    // Modal Edit Multi-Image Gallery & New Files Queue
    const editImagesInput = document.getElementById('edit_images');
    const editExistingGalleryContainer = document.getElementById('editExistingGalleryContainer');
    const editExistingGalleryGrid = document.getElementById('editExistingGalleryGrid');
    const editNewImagePreviewContainer = document.getElementById('editNewImagePreviewContainer');
    const editNewImagePreviewGrid = document.getElementById('editNewImagePreviewGrid');
    const editNewImageCount = document.getElementById('editNewImageCount');
    const btnClearEditNewImages = document.getElementById('btnClearEditNewImages');

    let editExistingGallery = [];
    let editRemovedImagePaths = [];
    let editNewFiles = [];
    let editFetchToken = 0;

    function renderEditExistingGallery() {
        editExistingGalleryGrid.innerHTML = '';
        if (editExistingGallery.length === 0) {
            editExistingGalleryContainer.classList.add('d-none');
            return;
        }

        editExistingGalleryContainer.classList.remove('d-none');
        editExistingGallery.forEach((item, idx) => {
            const tile = document.createElement('div');
            tile.className = 'product-thumb-tile';

            const img = document.createElement('img');
            img.src = item.url;
            img.alt = 'Foto Produk';
            tile.appendChild(img);

            if (idx === 0) {
                const badge = document.createElement('span');
                badge.className = 'badge bg-success position-absolute bottom-0 start-0 m-1';
                badge.style.fontSize = '0.62rem';
                badge.textContent = 'Utama';
                tile.appendChild(badge);
            }

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-sm btn-danger position-absolute top-0 end-0 m-1 rounded-circle p-0 d-flex align-items-center justify-content-center';
            removeBtn.style.width = '22px';
            removeBtn.style.height = '22px';
            removeBtn.title = 'Hapus foto tersimpan ini';
            removeBtn.innerHTML = '<i class="bi bi-x"></i>';
            removeBtn.addEventListener('click', () => {
                if (item.path && !editRemovedImagePaths.includes(item.path)) {
                    editRemovedImagePaths.push(item.path);
                }
                editExistingGallery.splice(idx, 1);
                renderEditExistingGallery();
            });
            tile.appendChild(removeBtn);

            editExistingGalleryGrid.appendChild(tile);
        });
    }

    function renderEditNewFilesPreview() {
        editNewImagePreviewGrid.innerHTML = '';
        editNewImageCount.textContent = String(editNewFiles.length);

        if (editNewFiles.length === 0) {
            editNewImagePreviewContainer.classList.add('d-none');
            return;
        }

        editNewImagePreviewContainer.classList.remove('d-none');
        editNewFiles.forEach((file, idx) => {
            const tile = document.createElement('div');
            tile.className = 'product-thumb-tile border-success';

            const img = document.createElement('img');
            img.alt = file.name;
            const objectUrl = URL.createObjectURL(file);
            img.src = objectUrl;
            img.onload = () => URL.revokeObjectURL(objectUrl);
            tile.appendChild(img);

            const badge = document.createElement('span');
            badge.className = 'badge bg-primary position-absolute bottom-0 start-0 m-1';
            badge.style.fontSize = '0.62rem';
            badge.textContent = 'Baru';
            tile.appendChild(badge);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-sm btn-danger position-absolute top-0 end-0 m-1 rounded-circle p-0 d-flex align-items-center justify-content-center';
            removeBtn.style.width = '22px';
            removeBtn.style.height = '22px';
            removeBtn.title = 'Batalkan foto baru ini';
            removeBtn.innerHTML = '<i class="bi bi-x"></i>';
            removeBtn.addEventListener('click', () => {
                editNewFiles.splice(idx, 1);
                renderEditNewFilesPreview();
            });
            tile.appendChild(removeBtn);

            editNewImagePreviewGrid.appendChild(tile);
        });
    }

    function resetEditImageState() {
        editImagesInput.value = '';
        editExistingGallery = [];
        editRemovedImagePaths = [];
        editNewFiles = [];
        renderEditExistingGallery();
        renderEditNewFilesPreview();
    }

    editImagesInput.addEventListener('change', function() {
        if (this.files && this.files.length > 0) {
            const remainingSlots = Math.max(0, 10 - editExistingGallery.length - editNewFiles.length);
            const incoming = Array.from(this.files).slice(0, remainingSlots);
            incoming.forEach(f => editNewFiles.push(f));
            this.value = '';
            renderEditNewFilesPreview();
        }
    });

    btnClearEditNewImages.addEventListener('click', function() {
        editNewFiles = [];
        editImagesInput.value = '';
        renderEditNewFilesPreview();
    });

    // Inisialisasi & Reset TinyMCE serta state gambar saat modal dibuka/ditutup
    const modalCreateEl = document.getElementById('modalCreateProduct');
    const modalEditEl = document.getElementById('modalEditProduct');

    modalCreateEl.addEventListener('shown.bs.modal', function() {
        initProductEditor('create_description');
    });

    modalCreateEl.addEventListener('hidden.bs.modal', function() {
        destroyProductEditor('create_description');
        formCreate.reset();
        resetCreateImagesState();
        createErrors.classList.add('d-none');
        createErrors.innerHTML = '';
    });

    modalEditEl.addEventListener('shown.bs.modal', function() {
        initProductEditor('edit_description');
    });

    modalEditEl.addEventListener('hidden.bs.modal', function() {
        destroyProductEditor('edit_description');
        formEdit.reset();
        resetEditImageState();
        editErrors.classList.add('d-none');
        editErrors.innerHTML = '';
    });

    // Form Create Submit via AJAX
    const formCreate = document.getElementById('formCreateProduct');
    const btnSubmitCreate = document.getElementById('btnSubmitCreateProduct');
    const createErrors = document.getElementById('createProductErrors');

    formCreate.addEventListener('submit', function(e) {
        e.preventDefault();
        syncProductEditor('create_description');
        btnSubmitCreate.disabled = true;
        const spinner = btnSubmitCreate.querySelector('.spinner-border');
        spinner.classList.remove('d-none');
        createErrors.classList.add('d-none');
        createErrors.innerHTML = '';

        const formData = new FormData(formCreate);
        formData.delete('images[]');
        createSelectedFiles.forEach(file => {
            formData.append('images[]', file);
        });

        fetch(formCreate.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => {
            if (!res.ok) {
                return res.json().then(errData => { throw errData; });
            }
            return res.json();
        })
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(modalCreateEl).hide();
                formCreate.reset();
                resetCreateImagesState();
                showNotification(data.message, 'success');
                fetchProducts();
            }
        })
        .catch(err => {
            console.error(err);
            let msg = 'Gagal menyimpan produk.';
            if (err.errors) {
                msg = '<ul class="mb-0 ps-3">' + Object.values(err.errors).map(e => `<li>${e[0]}</li>`).join('') + '</ul>';
            } else if (err.message) {
                msg = err.message;
            }
            createErrors.innerHTML = msg;
            createErrors.classList.remove('d-none');
        })
        .finally(() => {
            btnSubmitCreate.disabled = false;
            spinner.classList.add('d-none');
        });
    });

    // Form Edit Submit via AJAX
    const formEdit = document.getElementById('formEditProduct');
    const btnSubmitEdit = document.getElementById('btnSubmitEditProduct');
    const editErrors = document.getElementById('editProductErrors');

    formEdit.addEventListener('submit', function(e) {
        e.preventDefault();
        syncProductEditor('edit_description');
        btnSubmitEdit.disabled = true;
        const spinner = btnSubmitEdit.querySelector('.spinner-border');
        spinner.classList.remove('d-none');
        editErrors.classList.add('d-none');
        editErrors.innerHTML = '';

        const formData = new FormData(formEdit);
        formData.delete('images[]');
        editNewFiles.forEach(file => {
            formData.append('images[]', file);
        });
        editRemovedImagePaths.forEach(path => {
            formData.append('removed_images[]', path);
        });

        fetch(formEdit.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => {
            if (!res.ok) {
                return res.json().then(errData => { throw errData; });
            }
            return res.json();
        })
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(modalEditEl).hide();
                formEdit.reset();
                resetEditImageState();
                showNotification(data.message, 'success');
                fetchProducts();
            }
        })
        .catch(err => {
            console.error(err);
            let msg = 'Gagal memperbarui produk.';
            if (err.errors) {
                msg = '<ul class="mb-0 ps-3">' + Object.values(err.errors).map(e => `<li>${e[0]}</li>`).join('') + '</ul>';
            } else if (err.message) {
                msg = err.message;
            }
            editErrors.innerHTML = msg;
            editErrors.classList.remove('d-none');
        })
        .finally(() => {
            btnSubmitEdit.disabled = false;
            spinner.classList.add('d-none');
        });
    });

    // Execute Delete via AJAX (from Modal)
    const btnExecuteDelete = document.getElementById('btnExecuteDeleteProduct');
    btnExecuteDelete.addEventListener('click', function() {
        const url = this.getAttribute('data-url');
        const id = this.getAttribute('data-id');
        const spinner = this.querySelector('.spinner-border');

        this.disabled = true;
        spinner.classList.remove('d-none');

        fetch(url, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            bootstrap.Modal.getInstance(document.getElementById('modalConfirmDeleteProduct')).hide();
            if (data.success) {
                showNotification(data.message, 'success');
                // Smooth remove row / mobile card
                const rows = document.querySelectorAll(`[data-product-row="${id}"]`);
                if (rows.length > 0) {
                    rows.forEach(row => {
                        row.style.transition = 'all 0.3s ease';
                        row.style.opacity = '0';
                    });
                    setTimeout(() => {
                        fetchProducts();
                    }, 350);
                } else {
                    fetchProducts();
                }
            } else {
                showNotification(data.message || 'Gagal menghapus produk.', 'danger');
            }
        })
        .catch(err => {
            console.error(err);
            showNotification('Terjadi kesalahan saat menghapus produk.', 'danger');
        })
        .finally(() => {
            this.disabled = false;
            spinner.classList.add('d-none');
        });
    });

    // Initial binding
    bindDynamicEvents();
});
</script>
@endsection
