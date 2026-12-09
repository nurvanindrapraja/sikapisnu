@extends('layouts.app')

@section('title', $event->title . ' - Laporan Kegiatan Terlaksana')
@section('og_description', \Illuminate\Support\Str::limit(strip_tags((string) ($event->description ?: 'Kegiatan ' . $event->title . ' oleh ' . $organizerName . ' pada ' . $formattedEventDate . ' (' . $event->start_time . ' - ' . $event->end_time . ' WIB) diikuti oleh ' . $participantCount . ' peserta.')), 180))
@if(count($photos) > 0)
@section('og_image', asset('storage/' . $photos[0]))
@endif

@section('content')
@php
    $publicUrl = route('event.public.show', $event->unique_code);
    $waShareText = "Laporan Kegiatan Terlaksana *{$organizerName}*\n\n"
        . "*{$event->title}*\n"
        . "Tanggal: {$formattedEventDate} ({$event->start_time} - {$event->end_time} WIB)\n"
        . "Jumlah Peserta: {$participantCount} Orang\n\n"
        . "Lihat detail, LPJ, dokumentasi & pemberitaan:\n{$publicUrl}";
    $waShareUrl = 'https://wa.me/?text=' . rawurlencode($waShareText);
@endphp

<div class="container py-4 py-md-5">
    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8">
            <!-- Header Logo & Penyelenggara -->
            <div class="text-center mb-4">
                <img src="{{ asset('images/logo_isnu.png') }}" alt="Logo ISNU" style="height: 64px;" class="mb-2">
                <h5 class="fw-bold text-success m-0">{{ strtoupper($organizerName) }}</h5>
                <small class="text-muted">Laporan Publik Kegiatan Terlaksana &bull; SIKAP ISNU Kota Surabaya</small>
            </div>

            <!-- Main Public Event Report Card -->
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden mb-4">
                <!-- Hero Header -->
                <div class="card-header bg-isnu text-white p-4 p-md-5 border-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="badge bg-white text-success px-3 py-2 rounded-pill fw-bold shadow-sm">
                            <i class="bi bi-check-circle-fill me-1"></i> KEGIATAN TERLAKSANA
                        </span>
                        @if($event->workgroup)
                            <span class="badge bg-white bg-opacity-25 text-white border border-white border-opacity-25 px-3 py-2 rounded-pill">
                                <i class="bi bi-people-fill me-1"></i> Pokja: {{ $event->workgroup->name }}
                            </span>
                        @elseif($event->section)
                            <span class="badge bg-white bg-opacity-25 text-white border border-white border-opacity-25 px-3 py-2 rounded-pill">
                                <i class="bi bi-diagram-2 me-1"></i> Seksi: {{ $event->section->name }}
                            </span>
                        @endif
                        @if($event->program)
                            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-semibold">
                                <i class="bi bi-card-checklist me-1"></i> {{ $event->program->name }}
                            </span>
                        @endif
                    </div>

                    <h2 class="fw-bold text-white mb-3 lh-sm">{{ $event->title }}</h2>

                    <div class="d-flex flex-wrap gap-3 text-white small opacity-90">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-calendar-event-fill text-warning"></i>
                            <span>{{ $event->event_date->translatedFormat('l, d F Y') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-clock-fill text-warning"></i>
                            <span>{{ $event->start_time }} - {{ $event->end_time }} WIB</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-geo-alt-fill text-warning"></i>
                            <span>{{ ucfirst($event->method) }} - {{ $event->location }}</span>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4 p-md-5">
                    <!-- Ringkasan Statistik Kegiatan -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="bg-light border rounded-4 p-3 h-100 d-flex align-items-center gap-3">
                                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                    <i class="bi bi-people-fill fs-5"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Jumlah Peserta</small>
                                    <strong class="fs-5 text-dark lh-1">{{ number_format($participantCount, 0, ',', '.') }} Orang</strong>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="bg-light border rounded-4 p-3 h-100 d-flex align-items-center gap-3">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                    <i class="bi bi-calendar-check-fill fs-5"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Tanggal &amp; Jam</small>
                                    <strong class="text-dark small d-block">{{ $formattedEventDate }}</strong>
                                    <span class="text-secondary" style="font-size: 0.78rem;">{{ $event->start_time }} - {{ $event->end_time }} WIB</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="bg-light border rounded-4 p-3 h-100 d-flex align-items-center gap-3">
                                <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                    <i class="bi bi-images fs-5"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Dokumentasi &amp; Media</small>
                                    <strong class="text-dark small d-block">{{ count($photos) }} Foto Dokumentasi</strong>
                                    <span class="text-secondary" style="font-size: 0.78rem;">{{ count($mediaLinks) }} Pemberitaan Online</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Deskripsi Kegiatan -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark mb-2">
                            <i class="bi bi-file-text-fill text-success me-2"></i> Deskripsi Kegiatan
                        </h6>
                        <div class="bg-light border rounded-4 p-3 p-md-4 text-secondary" style="line-height: 1.7;">
                            @if($event->description)
                                {!! nl2br(e($event->description)) !!}
                            @else
                                <span class="text-muted fst-italic">Belum ada deskripsi singkat untuk kegiatan ini.</span>
                            @endif
                        </div>
                    </div>

                    <!-- Link Laporan Pertanggungjawaban (LPJ) -->
                    <div class="mb-4 pt-3 border-top">
                        <h6 class="fw-bold text-dark mb-3">
                            <i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i> Laporan Pertanggungjawaban (LPJ)
                        </h6>
                        @if($event->lpj_file)
                            <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-3 bg-success-subtle border border-success-subtle rounded-4 p-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bg-white rounded-3 p-2 shadow-sm text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                        <i class="bi bi-file-earmark-pdf-fill fs-4"></i>
                                    </div>
                                    <div>
                                        <strong class="d-block text-dark">Laporan Pertanggungjawaban (LPJ).pdf</strong>
                                        <small class="text-success">Dokumen resmi LPJ kegiatan tersedia untuk publik</small>
                                    </div>
                                </div>
                                <button type="button"
                                        class="btn btn-sm btn-success rounded-pill px-4 py-2 fw-semibold shadow-sm flex-shrink-0"
                                        data-bs-toggle="modal"
                                        data-bs-target="#publicLpjPreviewModal">
                                    <i class="bi bi-download me-1"></i> Lihat / Unduh LPJ PDF
                                </button>
                            </div>
                        @else
                            <div class="bg-light border rounded-4 p-3 text-center text-muted small">
                                <i class="bi bi-file-earmark-x fs-4 d-block mb-1 text-secondary"></i>
                                Dokumen LPJ belum tersedia untuk kegiatan ini.
                            </div>
                        @endif
                    </div>

                    <!-- Galeri Foto Dokumentasi -->
                    <div class="mb-4 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="fw-bold text-dark m-0">
                                <i class="bi bi-camera-fill text-success me-2"></i> Dokumentasi Kegiatan
                            </h6>
                            @if(count($photos) > 0)
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                    {{ count($photos) }} Foto
                                </span>
                            @endif
                        </div>

                        @if(count($photos) > 0)
                            <div class="row g-3">
                                @foreach($photos as $idx => $photo)
                                    <div class="col-6 col-md-4">
                                        <a href="{{ asset('storage/' . $photo) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="d-block rounded-4 overflow-hidden border shadow-sm position-relative public-doc-thumb"
                                           data-photo-url="{{ asset('storage/' . $photo) }}"
                                           data-photo-title="Dokumentasi #{{ $idx + 1 }} - {{ $event->title }}">
                                            <img src="{{ asset('storage/' . $photo) }}"
                                                 alt="Dokumentasi {{ $idx + 1 }} - {{ $event->title }}"
                                                 class="w-100 object-fit-cover"
                                                 style="height: 165px;">
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="bg-light border rounded-4 p-3 text-center text-muted small">
                                <i class="bi bi-images fs-4 d-block mb-1 text-secondary"></i>
                                Belum ada foto dokumentasi yang diunggah.
                            </div>
                        @endif
                    </div>

                    <!-- Pemberitaan Media Online -->
                    <div class="pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="fw-bold text-dark m-0">
                                <i class="bi bi-newspaper text-primary me-2"></i> Pemberitaan Media Online
                            </h6>
                            @if(count($mediaLinks) > 0)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">
                                    {{ count($mediaLinks) }} Media
                                </span>
                            @endif
                        </div>

                        @if(count($mediaLinks) > 0)
                            <div class="d-flex flex-column gap-2">
                                @foreach($mediaLinks as $media)
                                    <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-3 bg-light p-3 rounded-4 border">
                                        <div class="min-w-0">
                                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">
                                                    <i class="bi bi-globe2 me-1"></i> {{ $media['media_name'] ?? 'Media Online' }}
                                                </span>
                                                @if(!empty($media['title']))
                                                    <strong class="text-dark small text-break">{{ $media['title'] }}</strong>
                                                @endif
                                            </div>
                                            <div class="small text-muted text-break">{{ $media['url'] }}</div>
                                        </div>
                                        <a href="{{ $media['url'] }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold flex-shrink-0">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Baca Berita
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="bg-light border rounded-4 p-3 text-center text-muted small">
                                <i class="bi bi-newspaper fs-4 d-block mb-1 text-secondary"></i>
                                Belum ada tautan pemberitaan media online untuk kegiatan ini.
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Footer Bagikan Halaman Publik -->
                <div class="card-footer bg-light border-top p-4 d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
                    <div class="small text-muted text-center text-md-start">
                        <strong class="text-dark d-block">Bagikan Laporan Kegiatan Ini</strong>
                        <span>&copy; {{ date('Y') }} {{ $organizerName }} &bull; SIKAP ISNU</span>
                    </div>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <button type="button"
                                id="copyPublicEventLinkBtn"
                                data-url="{{ $publicUrl }}"
                                class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold">
                            <i class="bi bi-clipboard-fill me-1"></i>
                            <span id="copyPublicEventLinkLabel">Salin Link</span>
                        </button>
                        <a href="{{ $waShareUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                            <i class="bi bi-whatsapp me-1"></i> Bagikan ke WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($event->lpj_file)
<!-- Modal Preview LPJ PDF (Publik) -->
<div class="modal fade" id="publicLpjPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-isnu text-white border-0 py-3 px-4">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2 m-0">
                    <i class="bi bi-file-earmark-pdf-fill text-warning fs-5"></i>
                    <span>Pratinjau Laporan Pertanggungjawaban (LPJ)</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0 position-relative" style="min-height: 75vh; background-color: #eef2f0;">
                <div id="publicLpjPreviewLoading" class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-light bg-opacity-75" style="z-index: 5;">
                    <div class="spinner-border text-success mb-2" role="status">
                        <span class="visually-hidden">Memuat...</span>
                    </div>
                    <small class="text-muted fw-semibold">Memuat pratinjau dokumen LPJ PDF...</small>
                </div>
                <iframe id="publicLpjPreviewIframe"
                        data-lpj-url="{{ asset('storage/' . $event->lpj_file) }}"
                        src="about:blank"
                        class="w-100 border-0 d-block"
                        style="height: 75vh; background: #eef2f0;"
                        title="Pratinjau LPJ PDF"></iframe>
            </div>
            <div class="modal-footer bg-light border-0 px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted">Laporan Pertanggungjawaban (LPJ) &mdash; {{ $event->title }}</small>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ asset('storage/' . $event->lpj_file) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Tab Baru
                    </a>
                    <a href="{{ asset('storage/' . $event->lpj_file) }}"
                       download="LPJ-{{ \Illuminate\Support\Str::slug(\Illuminate\Support\Str::limit($event->title, 50, '')) ?: 'kegiatan' }}.pdf"
                       class="btn btn-sm btn-success rounded-pill px-3 fw-semibold shadow-sm">
                        <i class="bi bi-download me-1"></i> Unduh LPJ PDF
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Lightbox Modal Foto Dokumentasi -->
<div class="modal fade" id="publicDocLightbox" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white border-0 py-2 px-3">
                <small class="fw-semibold text-truncate pe-2" id="publicDocLightboxTitle">Dokumentasi Kegiatan</small>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0 bg-black text-center">
                <img id="publicDocLightboxImg" src="" alt="Dokumentasi" class="img-fluid" style="max-height: 78vh;">
            </div>
            <div class="modal-footer bg-dark border-0 py-2 px-3 justify-content-between">
                <a id="publicDocLightboxOriginal" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light rounded-pill px-3">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Ukuran Penuh
                </a>
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const publicLpjModal = document.getElementById('publicLpjPreviewModal');
        const publicLpjIframe = document.getElementById('publicLpjPreviewIframe');
        const publicLpjLoading = document.getElementById('publicLpjPreviewLoading');
        if (publicLpjModal && publicLpjIframe) {
            publicLpjModal.addEventListener('show.bs.modal', function () {
                const url = publicLpjIframe.getAttribute('data-lpj-url');
                if (!url) return;
                if (publicLpjLoading) publicLpjLoading.classList.remove('d-none');
                publicLpjIframe.src = url + (url.includes('?') ? '&' : '?') + '_t=' + Date.now();
            });
            publicLpjIframe.addEventListener('load', function () {
                if (publicLpjIframe.src && publicLpjIframe.src !== 'about:blank' && publicLpjLoading) {
                    publicLpjLoading.classList.add('d-none');
                }
            });
            publicLpjModal.addEventListener('hidden.bs.modal', function () {
                publicLpjIframe.src = 'about:blank';
                if (publicLpjLoading) publicLpjLoading.classList.remove('d-none');
            });
        }

        const copyBtn = document.getElementById('copyPublicEventLinkBtn');
        const copyLabel = document.getElementById('copyPublicEventLinkLabel');
        if (copyBtn && copyLabel) {
            copyBtn.addEventListener('click', function () {
                const url = copyBtn.getAttribute('data-url');
                if (!url) return;
                navigator.clipboard.writeText(url).then(function () {
                    copyLabel.textContent = 'Link Disalin!';
                    setTimeout(function () {
                        copyLabel.textContent = 'Salin Link';
                    }, 2200);
                });
            });
        }

        const lightboxEl = document.getElementById('publicDocLightbox');
        const lightboxImg = document.getElementById('publicDocLightboxImg');
        const lightboxTitle = document.getElementById('publicDocLightboxTitle');
        const lightboxOriginal = document.getElementById('publicDocLightboxOriginal');

        if (lightboxEl && typeof bootstrap !== 'undefined') {
            const modal = new bootstrap.Modal(lightboxEl);
            document.querySelectorAll('.public-doc-thumb').forEach(function (thumb) {
                thumb.addEventListener('click', function (e) {
                    e.preventDefault();
                    const url = thumb.getAttribute('data-photo-url');
                    const title = thumb.getAttribute('data-photo-title') || 'Dokumentasi Kegiatan';
                    if (lightboxImg) lightboxImg.src = url;
                    if (lightboxTitle) lightboxTitle.textContent = title;
                    if (lightboxOriginal) lightboxOriginal.href = url;
                    modal.show();
                });
            });
        }
    });
</script>
@endsection
