@php
    $currentSort = $sort ?? 'uploaded_at';
    $currentDir = $dir ?? 'desc';
    $sortColumns = [
        'title' => 'Judul Dokumen',
        'document_number' => 'Nomor Dokumen',
        'issued_date' => 'Tgl Penerbitan',
        'uploaded_at' => 'Waktu Entri & Pengunggah',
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
                    @endphp
                    <th>
                        <a href="#"
                           class="doc-sortable-col text-decoration-none d-inline-flex align-items-center gap-1 {{ $isActive ? 'text-success fw-bold' : 'text-dark' }}"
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
                <th class="text-end" style="width: 220px;">File &amp; Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($documents as $index => $doc)
                <tr>
                    <td>{{ $documents->firstItem() + $index }}</td>
                    <td>
                        <div class="d-flex align-items-start gap-2">
                            <div class="bg-danger-subtle text-danger rounded-3 p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                <i class="bi bi-file-earmark-pdf-fill fs-5"></i>
                            </div>
                            <div class="min-w-0">
                                <strong class="d-block text-dark text-break">{{ $doc->title }}</strong>
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                    @if($doc->category)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                            {{ $doc->category }}
                                        </span>
                                    @endif
                                    <small class="text-muted">PDF &bull; {{ $doc->formatted_file_size }}</small>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <code class="fw-semibold text-dark">{{ $doc->document_number }}</code>
                    </td>
                    <td>
                        <strong class="d-block text-dark">{{ $doc->issued_date?->translatedFormat('d M Y') ?? '-' }}</strong>
                    </td>
                    <td>
                        <strong class="d-block text-dark small">
                            <i class="bi bi-person-circle text-success me-1"></i> {{ $doc->uploader?->name ?? 'Sistem' }}
                        </strong>
                        <small class="text-muted">
                            <i class="bi bi-clock me-1"></i>
                            {{ ($doc->uploaded_at ?? $doc->created_at)?->translatedFormat('d M Y, H:i') }} WIB
                        </small>
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1 btn-preview-doc"
                                    data-preview-url="{{ route('admin.important_documents.preview', $doc->id) }}"
                                    data-download-url="{{ route('admin.important_documents.download', $doc->id) }}"
                                    data-doc-title="{{ $doc->title }}"
                                    data-doc-number="{{ $doc->document_number }}"
                                    title="Pratinjau PDF">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                            <a href="{{ route('admin.important_documents.download', $doc->id) }}"
                               class="btn btn-sm btn-outline-success rounded-pill px-2 py-1"
                               title="Unduh PDF">
                                <i class="bi bi-download"></i>
                            </a>
                            @if($canManage)
                                <button type="button"
                                        class="btn btn-sm btn-outline-warning rounded-pill px-2 py-1 btn-edit-doc"
                                        data-update-url="{{ route('admin.important_documents.update', $doc->id) }}"
                                        data-title="{{ $doc->title }}"
                                        data-document-number="{{ $doc->document_number }}"
                                        data-category="{{ $doc->category }}"
                                        data-issued-date="{{ $doc->issued_date?->format('Y-m-d') }}"
                                        data-filename="{{ $doc->original_filename }}"
                                        title="Edit Dokumen">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger rounded-pill px-2 py-1 btn-delete-doc"
                                        data-delete-url="{{ route('admin.important_documents.destroy', $doc->id) }}"
                                        data-doc-title="{{ $doc->title }}"
                                        data-doc-number="{{ $doc->document_number }}"
                                        title="Hapus Dokumen">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-folder2-open fs-1 d-block mb-2 text-secondary"></i>
                        @if(($search ?? '') !== '' || ($category ?? '') !== '')
                            Tidak ditemukan dokumen penting yang sesuai dengan filter pencarian.
                        @else
                            Belum ada dokumen penting (MoU / PKS) yang diunggah.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Mobile Card View (< 768px) -->
<div class="d-md-none p-3 d-flex flex-column gap-3">
    @forelse($documents as $doc)
        <div class="card border rounded-4 shadow-sm bg-white">
            <div class="card-body p-3">
                <div class="d-flex align-items-start gap-2 mb-2">
                    <div class="bg-danger-subtle text-danger rounded-3 p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                        <i class="bi bi-file-earmark-pdf-fill fs-5"></i>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <h6 class="fw-bold text-dark mb-1 text-break">{{ $doc->title }}</h6>
                        <code class="small d-block text-dark">{{ $doc->document_number }}</code>
                    </div>
                </div>

                @if($doc->category)
                    <div class="mb-2">
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 small">
                            {{ $doc->category }}
                        </span>
                    </div>
                @endif

                <div class="bg-light rounded-3 p-3 small mb-3">
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <span class="text-muted">Tgl Penerbitan:</span>
                        <span class="fw-semibold text-dark text-end">{{ $doc->issued_date?->translatedFormat('d M Y') ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <span class="text-muted">Ukuran File:</span>
                        <span class="text-dark text-end">PDF ({{ $doc->formatted_file_size }})</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <span class="text-muted">Diunggah Oleh:</span>
                        <span class="fw-semibold text-dark text-end">{{ $doc->uploader?->name ?? 'Sistem' }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2">
                        <span class="text-muted">Waktu Entri:</span>
                        <span class="text-secondary text-end">{{ ($doc->uploaded_at ?? $doc->created_at)?->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="button"
                            class="btn btn-sm btn-outline-primary rounded-pill flex-grow-1 fw-semibold btn-preview-doc"
                            data-preview-url="{{ route('admin.important_documents.preview', $doc->id) }}"
                            data-download-url="{{ route('admin.important_documents.download', $doc->id) }}"
                            data-doc-title="{{ $doc->title }}"
                            data-doc-number="{{ $doc->document_number }}">
                        <i class="bi bi-eye-fill me-1"></i> Lihat PDF
                    </button>
                    <a href="{{ route('admin.important_documents.download', $doc->id) }}"
                       class="btn btn-sm btn-outline-success rounded-pill flex-grow-1 fw-semibold">
                        <i class="bi bi-download me-1"></i> Unduh
                    </a>
                    @if($canManage)
                        <button type="button"
                                class="btn btn-sm btn-outline-warning rounded-pill px-3 btn-edit-doc"
                                data-update-url="{{ route('admin.important_documents.update', $doc->id) }}"
                                data-title="{{ $doc->title }}"
                                data-document-number="{{ $doc->document_number }}"
                                data-category="{{ $doc->category }}"
                                data-issued-date="{{ $doc->issued_date?->format('Y-m-d') }}"
                                data-filename="{{ $doc->original_filename }}"
                                title="Edit Dokumen">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button type="button"
                                class="btn btn-sm btn-outline-danger rounded-pill px-3 btn-delete-doc"
                                data-delete-url="{{ route('admin.important_documents.destroy', $doc->id) }}"
                                data-doc-title="{{ $doc->title }}"
                                data-doc-number="{{ $doc->document_number }}"
                                title="Hapus Dokumen">
                            <i class="bi bi-trash-fill"></i>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="text-center py-5 text-muted bg-light rounded-4">
            <i class="bi bi-folder2-open fs-1 d-block mb-2 text-secondary"></i>
            @if(($search ?? '') !== '' || ($category ?? '') !== '')
                Tidak ditemukan dokumen penting yang sesuai dengan filter pencarian.
            @else
                Belum ada dokumen penting (MoU / PKS) yang diunggah.
            @endif
        </div>
    @endforelse
</div>

<div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 px-3 pb-3">
    <div class="small text-muted">
        Menampilkan {{ $documents->firstItem() ?? 0 }} - {{ $documents->lastItem() ?? 0 }} dari total {{ $documents->total() }} Dokumen Penting
    </div>
    <div>
        {{ $documents->links() }}
    </div>
</div>
