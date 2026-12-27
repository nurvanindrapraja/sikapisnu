@extends('layouts.admin')

@section('title', 'Tambah Produk Merchandise Baru - Admin PCNU')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">Manajemen Produk</a></li>
                <li class="breadcrumb-item active" aria-current="page">Tambah Produk Baru</li>
            </ol>
        </nav>
        <h4 class="fw-bold text-dark mb-0">Tambah Produk Merchandise Baru</h4>
        <p class="text-muted small mb-0">Input data seragam, batik, kaos, pin, buku, atau cinderamata resmi ISNU.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4">
            <strong class="d-block mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terdapat kesalahan pengisian data:</strong>
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="name" class="form-label fw-bold small text-dark">Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" class="form-control rounded-3" value="{{ old('name') }}" placeholder="Contoh: Jas Resmi ISNU Standar Nasional" required>
                    </div>

                    <div class="col-md-4">
                        <label for="category" class="form-label fw-bold small text-dark">Kategori <span class="text-danger">*</span></label>
                        <select id="category" name="category" class="form-select rounded-3" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($categories as $key => $name)
                                @if($key !== 'all')
                                    <option value="{{ $key }}" {{ old('category') === $key ? 'selected' : '' }}>{{ $name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="price" class="form-label fw-bold small text-dark">Harga (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">Rp</span>
                            <input type="number" id="price" name="price" class="form-control" value="{{ old('price') }}" min="0" step="1000" placeholder="150000" required>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label for="stock" class="form-label fw-bold small text-dark">Jumlah Stok (Unit) <span class="text-danger">*</span></label>
                        <input type="number" id="stock" name="stock" class="form-control rounded-3" value="{{ old('stock', 10) }}" min="0" required>
                    </div>

                    <div class="col-md-4">
                        <label for="weight_grams" class="form-label fw-bold small text-dark">Perkiraan Berat (Gram)</label>
                        <div class="input-group">
                            <input type="number" id="weight_grams" name="weight_grams" class="form-control" value="{{ old('weight_grams', 250) }}" min="0">
                            <span class="input-group-text bg-light">gram</span>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="images" class="form-label fw-bold small text-dark">Foto Produk Merchandise <span class="text-muted fw-normal">(Bisa pilih lebih dari 1 gambar)</span></label>
                        <input type="file" id="images" name="images[]" class="form-control rounded-3" accept="image/*" multiple>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Format: JPG, PNG, WEBP. Maksimal 5MB per foto (hingga 10 foto). Foto pertama akan menjadi gambar utama.</small>

                        <!-- Preview Foto Live -->
                        <div id="imagePreviewContainer" class="mt-2 d-none">
                            <small class="text-muted d-block mb-1">Preview Foto Produk:</small>
                            <div id="imagePreviewGrid" class="d-flex flex-wrap gap-2"></div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label fw-bold small text-dark">Deskripsi &amp; Rincian Produk <span class="text-muted fw-normal">(Editor HTML)</span></label>
                        <textarea id="description" name="description" class="form-control rounded-3" rows="6" placeholder="Tuliskan spesifikasi bahan, ukuran yang tersedia, makna logo, atau rincian lainnya...">{{ old('description') }}</textarea>
                    </div>

                    <div class="col-12">
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold small text-dark" for="is_active">Aktifkan produk di katalog toko publik</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Batal</a>
                    <button type="submit" id="btnSubmitProduct" class="btn btn-isnu-primary rounded-pill px-4 fw-bold">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        <i class="bi bi-save me-1"></i> Simpan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js" referrerpolicy="origin"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.tinymce !== 'undefined') {
        window.tinymce.init({
            selector: '#description',
            license_key: 'gpl',
            menubar: false,
            branding: false,
            promotion: false,
            height: 300,
            plugins: 'lists link table code wordcount',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table link | removeformat | code',
            toolbar_mode: 'sliding',
            setup: function (editor) {
                editor.on('change keyup blur', function () {
                    editor.save();
                });
            }
        });
    }

    const inputImages = document.getElementById('images');
    const previewContainer = document.getElementById('imagePreviewContainer');
    const previewGrid = document.getElementById('imagePreviewGrid');
    const btnSubmit = document.getElementById('btnSubmitProduct');

    if (inputImages && previewGrid) {
        inputImages.addEventListener('change', function() {
            previewGrid.innerHTML = '';
            if (this.files && this.files.length > 0) {
                Array.from(this.files).forEach(function(file, idx) {
                    const wrap = document.createElement('div');
                    wrap.className = 'position-relative border rounded-3 p-1 bg-light';
                    wrap.style.width = '104px';
                    wrap.style.height = '104px';
                    const img = document.createElement('img');
                    img.className = 'rounded-2 w-100 h-100 object-fit-cover';
                    img.alt = file.name;
                    const url = URL.createObjectURL(file);
                    img.src = url;
                    img.onload = () => URL.revokeObjectURL(url);
                    wrap.appendChild(img);
                    if (idx === 0) {
                        const badge = document.createElement('span');
                        badge.className = 'badge bg-success position-absolute bottom-0 start-0 m-1';
                        badge.style.fontSize = '0.62rem';
                        badge.textContent = 'Utama';
                        wrap.appendChild(badge);
                    }
                    previewGrid.appendChild(wrap);
                });
                previewContainer.classList.remove('d-none');
            } else {
                previewContainer.classList.add('d-none');
            }
        });
    }

    const form = inputImages ? inputImages.closest('form') : null;
    if (form) {
        form.addEventListener('submit', function() {
            if (typeof window.tinymce !== 'undefined' && window.tinymce.get('description')) {
                window.tinymce.get('description').save();
            }
            btnSubmit.disabled = true;
            const spinner = btnSubmit.querySelector('.spinner-border');
            if (spinner) spinner.classList.remove('d-none');
        });
    }
});
</script>
@endsection
