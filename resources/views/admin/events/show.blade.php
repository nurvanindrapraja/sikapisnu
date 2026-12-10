@extends('layouts.admin')

@section('title', $event->title . ' - Detail Kegiatan ISNU')
@section('header_title', 'Detail Kegiatan & Presensi')

@section('content')
@php
    $canManageEvent = auth()->user()->canManageEvent($event);
    $canPreviewCertificate = auth()->user()->canPreviewEventCertificate($event) && $event->certificate_enabled;
    $canAddManualPresence = auth()->user()->canAddManualEventPresence($event);
    $isCompletedEvent = $event->status === 'completed';
    $publicReportUrl = route('event.public.show', $event->unique_code);
    $mediaLinks = is_array($event->media_links) ? $event->media_links : [];
    $photoCount = is_array($event->documentation_photos) ? count(array_filter($event->documentation_photos)) : 0;
@endphp
<div class="mb-4">
    <a href="{{ route('admin.events.index') }}"
       class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-inline-flex align-items-center justify-content-center btn-mobile-icon"
       title="Kembali ke Daftar Kegiatan"
       aria-label="Kembali ke Daftar Kegiatan">
        <i class="bi bi-arrow-left"></i>
        <span class="d-none d-md-inline ms-1">Kembali ke Daftar Kegiatan</span>
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
        <strong class="d-block mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i> Terjadi kesalahan validasi:</strong>
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row g-4 mb-4">
    <!-- Event Details Card -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                                <i class="bi bi-calendar-event me-1"></i> {{ strtoupper($event->status) }}
                            </span>
                            @if($event->workgroup)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-1 rounded-pill text-wrap text-start mw-100" style="white-space: normal;">
                                    <i class="bi bi-people-fill me-1"></i> Pokja: {{ $event->workgroup->name }}
                                </span>
                            @elseif($event->section)
                                <span class="badge bg-light text-dark border px-3 py-1 rounded-pill text-wrap text-start mw-100" style="white-space: normal;">
                                    <i class="bi bi-diagram-2 text-success me-1"></i> Seksi: {{ $event->section->name }}
                                </span>
                            @endif
                            @if($event->program)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill text-wrap text-start mw-100" style="white-space: normal;">
                                    <i class="bi bi-card-checklist me-1"></i> Program: {{ $event->program->name }}
                                </span>
                            @endif
                            @if($event->budget !== null)
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-3 py-1 rounded-pill">
                                    <i class="bi bi-cash-stack text-warning me-1"></i> RAB: {{ $event->formatted_budget }}
                                </span>
                            @endif
                        </div>
                        <h4 class="fw-bold text-dark m-0 text-break">{{ $event->title }}</h4>
                    </div>
                    <div class="d-flex align-items-center gap-1 gap-md-2 flex-shrink-0">
                        @if($isCompletedEvent)
                        <a href="{{ $publicReportUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-sm btn-outline-success rounded-pill px-2 px-md-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 text-nowrap btn-mobile-icon"
                           title="Buka Halaman Publik Kegiatan"
                           aria-label="Share Kegiatan Publik">
                            <i class="bi bi-share-fill"></i>
                            <span class="d-none d-md-inline ms-1">Share Publik</span>
                        </a>
                        @endif
                        @if($canManageEvent)
                        <button type="button"
                                class="btn btn-sm btn-outline-warning rounded-pill px-2 px-md-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 text-nowrap btn-mobile-icon"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditEvent"
                                title="Edit Kegiatan"
                                aria-label="Edit Kegiatan">
                            <i class="bi bi-pencil-square"></i>
                            <span class="d-none d-md-inline ms-1">Edit Kegiatan</span>
                        </button>
                        @endif
                    </div>
                </div>

                <p class="text-secondary mb-3">{{ $event->description ?: 'Tidak ada deskripsi singkat.' }}</p>

                @if($event->program)
                    <div class="alert alert-primary bg-primary-subtle border-primary-subtle rounded-4 p-3 mb-4 shadow-sm">
                        <div class="d-flex align-items-start gap-3">
                            <div class="bg-primary text-white rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                <i class="bi bi-card-checklist fs-5"></i>
                            </div>
                            <div class="small">
                                <strong class="text-primary-emphasis d-block mb-1">
                                    Menginduk Program Kerja: {{ $event->program->name }}
                                    @if($event->program->code) ({{ $event->program->code }}) @endif
                                </strong>
                                <div class="text-secondary">
                                    @if($event->program->indicator)
                                        <div><i class="bi bi-check2-circle text-success me-1"></i> <strong>Indikator:</strong> {{ $event->program->indicator }}</div>
                                    @endif
                                    @if($event->program->target)
                                        <div><i class="bi bi-bullseye text-danger me-1"></i> <strong>Target:</strong> {{ $event->program->target }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="row g-3 bg-light p-3 rounded-4 mb-4">
                    <div class="col-md-6">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-white p-2 rounded-circle shadow-sm text-success"><i class="bi bi-geo-alt-fill fs-5"></i></div>
                            <div>
                                <small class="text-muted d-block">Metode & Lokasi</small>
                                <strong class="text-dark">
                                    {{ ucfirst($event->method) }} - {{ $event->location }}
                                </strong>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-white p-2 rounded-circle shadow-sm text-success"><i class="bi bi-clock-fill fs-5"></i></div>
                            <div>
                                <small class="text-muted d-block">Waktu Pelaksanaan</small>
                                <strong class="text-dark">
                                    {{ $event->event_date->translatedFormat('l, d F Y') }} ({{ $event->start_time }} - {{ $event->end_time }} WIB)
                                </strong>
                            </div>
                        </div>
                    </div>
                    @if($event->method === 'daring' && $event->meeting_link)
                        <div class="col-12 border-top pt-2 mt-2">
                            <small class="text-muted d-block mb-1"><i class="bi bi-camera-video me-1"></i> Link Meeting Virtual / Daring:</small>
                            <a href="{{ $event->meeting_link }}" target="_blank" class="fw-bold text-primary text-break">
                                {{ $event->meeting_link }} <i class="bi bi-box-arrow-up-right ms-1 small"></i>
                            </a>
                        </div>
                    @endif
                </div>

                @if($canPreviewCertificate)
                    <!-- Preview Contoh Sertifikat Kegiatan (Khusus Admin, Ketua, dan Sekretaris) -->
                    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 bg-success-subtle bg-opacity-50 border border-success-subtle rounded-4 p-3 mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 42px; height: 42px;">
                                <i class="bi bi-award-fill fs-5 text-warning"></i>
                            </div>
                            <div>
                                <strong class="text-dark d-block">Sertifikat Kegiatan Peserta (PDF)</strong>
                                <small class="text-secondary">
                                    Pratinjau contoh desain, kop penyelenggara, tanda tangan Ketua &amp; Sekretaris, serta stempel resmi sebelum diunduh peserta.
                                </small>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                            <button type="button"
                                    class="btn btn-sm btn-isnu-primary rounded-pill px-3 fw-semibold shadow-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalPreviewCertificate">
                                <i class="bi bi-eye-fill me-1"></i> Preview Contoh Sertifikat
                            </button>
                            <a href="{{ route('admin.events.certificate.preview', $event->id) }}"
                               target="_blank"
                               class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold"
                               title="Buka Preview PDF di Tab Baru">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Tab Baru
                            </a>
                        </div>
                    </div>
                @endif

                <!-- LPJ & Documentation Section -->
                <div class="border-top pt-4">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                        <h6 class="fw-bold text-dark m-0 min-w-0"><i class="bi bi-folder-symlink-fill text-success me-2"></i> Laporan (LPJ) &amp; Foto Dokumentasi</h6>
                        @if($canManageEvent)
                        <button type="button"
                                class="btn btn-sm btn-outline-success rounded-pill px-2 px-md-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 text-nowrap btn-mobile-icon"
                                data-bs-toggle="modal"
                                data-bs-target="#modalUploadReport"
                                title="Upload LPJ / Foto"
                                aria-label="Upload LPJ / Foto">
                            <i class="bi bi-cloud-upload-fill"></i>
                            <span class="d-none d-md-inline ms-1">Upload LPJ / Foto</span>
                        </button>
                        @endif
                    </div>

                    <!-- LPJ PDF File -->
                    <div class="mb-3">
                        @if($event->lpj_file)
                            @php
                                $lpjUrl = asset('storage/'.$event->lpj_file);
                                $lpjFilename = 'LPJ-'.(\Illuminate\Support\Str::slug(\Illuminate\Support\Str::limit($event->title, 50, '')) ?: 'kegiatan').'.pdf';
                            @endphp
                            <div class="d-flex align-items-center justify-content-between gap-2 bg-success-subtle p-3 rounded-3 border border-success-subtle">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <i class="bi bi-file-earmark-pdf-fill text-danger fs-3 flex-shrink-0"></i>
                                    <div class="min-w-0">
                                        <strong class="d-block text-dark text-break">Laporan Pertanggungjawaban (LPJ).pdf</strong>
                                        <small class="text-success">File LPJ Resmi Tersimpan</small>
                                    </div>
                                </div>
                                <button type="button"
                                        class="btn btn-sm btn-success rounded-pill px-2 px-md-3 d-inline-flex align-items-center justify-content-center flex-shrink-0 text-nowrap btn-mobile-icon fw-semibold shadow-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPreviewLpj"
                                        title="Pratinjau & Unduh LPJ PDF"
                                        aria-label="Pratinjau & Unduh LPJ PDF">
                                    <i class="bi bi-download"></i>
                                    <span class="d-none d-md-inline ms-1">Unduh LPJ PDF</span>
                                </button>
                            </div>
                        @else
                            <div class="bg-light p-3 rounded-3 text-center text-muted small border">
                                <i class="bi bi-file-earmark-x d-block fs-4 mb-1 text-secondary"></i>
                                Belum ada dokumen LPJ (PDF) yang diunggah.
                            </div>
                        @endif
                    </div>

                    <!-- Documentation Photos Gallery -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold small text-muted mb-2">Foto Dokumentasi Kegiatan:</label>
                        @if($event->documentation_photos && count($event->documentation_photos) > 0)
                            <div class="row g-2">
                                @foreach($event->documentation_photos as $index => $photo)
                                    <div class="col-4 col-md-3 position-relative">
                                        <a href="{{ asset('storage/'.$photo) }}"
                                           class="d-block event-photo-preview-trigger"
                                           data-photo-index="{{ $index }}"
                                           data-photo-url="{{ asset('storage/'.$photo) }}"
                                           data-photo-title="Foto Dokumentasi #{{ $index + 1 }} - {{ $event->title }}">
                                            <img src="{{ asset('storage/'.$photo) }}" alt="Dokumentasi {{ $index + 1 }}" class="img-fluid rounded-3 object-fit-cover shadow-sm w-100" style="height: 100px; cursor: pointer;">
                                        </a>
                                        @if($canManageEvent)
                                        <form action="{{ route('admin.events.delete_photo', [$event->id, $index]) }}" method="POST" class="position-absolute top-0 end-0 p-1">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm rounded-circle p-0 d-flex align-items-center justify-content-center" style="width: 22px; height: 22px;" title="Hapus foto ini">
                                                <i class="bi bi-x"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted small italic m-0">Belum ada foto dokumentasi yang diunggah.</p>
                        @endif
                    </div>
                </div>

                <!-- Online Media Coverage Section (Optional, Multiple Links) -->
                <div class="border-top pt-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <h6 class="fw-bold text-dark m-0">
                                <i class="bi bi-newspaper text-primary me-2"></i> Pemberitaan Media Online
                            </h6>
                            <span class="badge bg-light text-secondary border rounded-pill small">Opsional</span>
                            @if(count($mediaLinks) > 0)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill small">{{ count($mediaLinks) }} Media</span>
                            @endif
                        </div>
                        @if($canManageEvent)
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAddMediaLinks">
                            <i class="bi bi-plus-circle-fill me-1"></i> Tambah Link Berita
                        </button>
                        @endif
                    </div>

                    @if(count($mediaLinks) > 0)
                        <div class="d-flex flex-column gap-2">
                            @foreach($mediaLinks as $mIndex => $media)
                                <div class="d-flex align-items-start justify-content-between gap-2 bg-light p-3 rounded-3 border">
                                    <div class="min-w-0">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">
                                                <i class="bi bi-globe2 me-1"></i> {{ $media['media_name'] ?? 'Media Online' }}
                                            </span>
                                            @if(!empty($media['title']))
                                                <strong class="text-dark small text-break">{{ $media['title'] }}</strong>
                                            @endif
                                        </div>
                                        <a href="{{ $media['url'] }}" target="_blank" rel="noopener noreferrer" class="small text-primary text-break d-inline-flex align-items-center gap-1">
                                            <span>{{ $media['url'] }}</span>
                                            <i class="bi bi-box-arrow-up-right flex-shrink-0"></i>
                                        </a>
                                    </div>
                                    @if($canManageEvent)
                                        <form action="{{ route('admin.events.media_links.destroy', [$event->id, $mIndex]) }}" method="POST" class="flex-shrink-0" onsubmit="return confirm('Hapus tautan pemberitaan ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px;" title="Hapus tautan pemberitaan">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-light p-3 rounded-3 text-center text-muted small border">
                            <i class="bi bi-newspaper d-block fs-4 mb-1 text-secondary"></i>
                            Belum ada tautan pemberitaan media online yang ditambahkan.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- RSVP, Public Share & Presence Link Cards -->
    <div class="col-lg-4">
        <div class="d-flex flex-column gap-4 h-100">
            @if($isCompletedEvent)
            @php
                $waPublicText = "Laporan Kegiatan Terlaksana\n\n*{$event->title}*\nTanggal: "
                    . $event->event_date->translatedFormat('d F Y')
                    . " ({$event->start_time} - {$event->end_time} WIB)\n"
                    . "Jumlah Peserta: {$event->presences_count} Orang\n\n"
                    . "Lihat detail kegiatan, LPJ, dokumentasi & pemberitaan:\n{$publicReportUrl}";
                $waPublicUrl = 'https://wa.me/?text=' . rawurlencode($waPublicText);
            @endphp
            <!-- Link Share Publik Kegiatan Terlaksana Card -->
            <div class="card border-0 shadow-sm rounded-4 text-white overflow-hidden" style="background: linear-gradient(135deg, #065f46 0%, #059669 55%, #047857 100%);">
                <div class="card-body p-4 d-flex flex-column justify-content-between" x-data="{
                    publicLink: @js($publicReportUrl),
                    copiedPublic: false,
                    copyPublicLink() {
                        navigator.clipboard.writeText(this.publicLink);
                        this.copiedPublic = true;
                        setTimeout(() => this.copiedPublic = false, 2500);
                    }
                }">
                    <div>
                        <span class="badge bg-white text-success px-3 py-1 rounded-pill fw-bold mb-2">
                            <i class="bi bi-globe2 me-1"></i> SHARE KEGIATAN TERLAKSANA
                        </span>

                        <h5 class="fw-bold text-white mb-1">Laporan Publik Kegiatan</h5>
                        <p class="text-white-50 small mb-3">Bagikan tautan publik ini agar masyarakat dapat melihat detail kegiatan, jumlah peserta, LPJ, foto dokumentasi, dan pemberitaan online.</p>

                        <div class="row g-2 mb-3 text-center">
                            <div class="col-4">
                                <div class="bg-white text-dark rounded-3 p-2 shadow-sm">
                                    <div class="fs-6 fw-bold text-success lh-1">{{ $event->presences_count }}</div>
                                    <small class="text-muted" style="font-size: 0.68rem;">Peserta</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="bg-white text-dark rounded-3 p-2 shadow-sm">
                                    <div class="fs-6 fw-bold text-primary lh-1">{{ $photoCount }}</div>
                                    <small class="text-muted" style="font-size: 0.68rem;">Foto</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="bg-white text-dark rounded-3 p-2 shadow-sm">
                                    <div class="fs-6 fw-bold text-warning-emphasis lh-1">{{ count($mediaLinks) }}</div>
                                    <small class="text-muted" style="font-size: 0.68rem;">Media</small>
                                </div>
                            </div>
                        </div>

                        <div class="bg-black bg-opacity-25 p-3 rounded-3 mb-3 text-break">
                            <small class="text-white-50 d-block mb-1">URL Publik Kegiatan:</small>
                            <code class="text-warning small" x-text="publicLink"></code>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <button type="button" @click="copyPublicLink()" class="btn btn-warning w-100 fw-bold rounded-pill py-2 shadow-sm text-dark">
                            <i class="bi" :class="copiedPublic ? 'bi-check2-all' : 'bi-clipboard-fill'"></i>
                            <span x-text="copiedPublic ? 'Link Publik Disalin!' : 'Salin Link Share Publik'"></span>
                        </button>
                        <div class="d-flex gap-2">
                            <a href="{{ $waPublicUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-light text-success w-50 rounded-pill py-2 fw-semibold small">
                                <i class="bi bi-whatsapp me-1"></i> WhatsApp
                            </a>
                            <a :href="publicLink" target="_blank" rel="noopener noreferrer" class="btn btn-outline-light w-50 rounded-pill py-2 fw-semibold small">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Buka
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Link Konfirmasi Kehadiran (RSVP / Estimasi Peserta) Card -->
            <div class="card border-0 shadow-sm rounded-4 text-white overflow-hidden" style="background: linear-gradient(135deg, #0b5ed7 0%, #0d6efd 55%, #0a4fa3 100%);">
                <div class="card-body p-4 d-flex flex-column justify-content-between" x-data="{
                    rsvpLink: '{{ route('event.rsvp.show', $event->unique_code) }}',
                    copiedRsvp: false,
                    copyRsvpLink() {
                        navigator.clipboard.writeText(this.rsvpLink);
                        this.copiedRsvp = true;
                        setTimeout(() => this.copiedRsvp = false, 2500);
                    }
                }">
                    <div>
                        <span class="badge bg-white text-primary px-3 py-1 rounded-pill fw-bold mb-2">
                            <i class="bi bi-calendar2-check-fill me-1"></i> KONFIRMASI KEHADIRAN (RSVP)
                        </span>

                        <h5 class="fw-bold text-white mb-1">Estimasi Jumlah Peserta</h5>
                        <p class="text-white-50 small mb-3">Bagikan link ini sebelum acara untuk mengetahui perkiraan jumlah peserta yang akan hadir.</p>

                        <!-- Ringkasan Estimasi Peserta -->
                        <div class="row g-2 mb-3 text-center">
                            <div class="col-4">
                                <div class="bg-white text-dark rounded-3 p-2 shadow-sm">
                                    <div class="fs-5 fw-bold text-success lh-1">{{ $rsvpCounts['hadir'] }}</div>
                                    <small class="text-muted" style="font-size: 0.7rem;">Akan Hadir</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="bg-white text-dark rounded-3 p-2 shadow-sm">
                                    <div class="fs-5 fw-bold text-warning lh-1">{{ $rsvpCounts['ragu'] }}</div>
                                    <small class="text-muted" style="font-size: 0.7rem;">Ragu</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="bg-white text-dark rounded-3 p-2 shadow-sm">
                                    <div class="fs-5 fw-bold text-danger lh-1">{{ $rsvpCounts['tidak_hadir'] }}</div>
                                    <small class="text-muted" style="font-size: 0.7rem;">Tidak Hadir</small>
                                </div>
                            </div>
                        </div>

                        <!-- Status RSVP -->
                        @php $rsvpStatus = $event->rsvpStatus(); @endphp
                        <div class="p-3 rounded-3 mb-3 bg-white text-dark shadow-sm small">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="text-muted fw-semibold">Status RSVP:</span>
                                @if($rsvpStatus === 'open')
                                    <span class="badge bg-success text-white rounded-pill">DIBUKA</span>
                                @elseif($rsvpStatus === 'disabled')
                                    <span class="badge bg-secondary text-white rounded-pill">NONAKTIF</span>
                                @elseif($rsvpStatus === 'ended')
                                    <span class="badge bg-warning text-dark rounded-pill">BATAS WAKTU HABIS</span>
                                @else
                                    <span class="badge bg-secondary text-white rounded-pill">DITUTUP</span>
                                @endif
                            </div>
                            @if($event->rsvp_deadline_at)
                                <div class="text-secondary mt-2" style="font-size: 0.78rem;">
                                    <strong>Batas Akhir:</strong> {{ $event->rsvp_deadline_at->translatedFormat('d M Y H:i') }} WIB
                                </div>
                            @endif
                        </div>

                        <div class="bg-black bg-opacity-25 p-3 rounded-3 mb-3 text-break">
                            <small class="text-white-50 d-block mb-1">URL Konfirmasi Kehadiran:</small>
                            <code class="text-warning small" x-text="rsvpLink"></code>
                        </div>
                    </div>

                    <div>
                        <button type="button" @click="copyRsvpLink()" class="btn btn-warning w-100 fw-bold rounded-pill py-2 shadow-sm text-dark">
                            <i class="bi" :class="copiedRsvp ? 'bi-check2-all' : 'bi-clipboard-fill'"></i>
                            <span x-text="copiedRsvp ? 'Link Konfirmasi Disalin!' : 'Salin Link Konfirmasi'"></span>
                        </button>
                        <a :href="rsvpLink" target="_blank" class="btn btn-outline-light w-100 rounded-pill py-2 mt-2 fw-semibold">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka Halaman Konfirmasi
                        </a>
                    </div>
                </div>
            </div>

            <!-- Presence Link & Unique Share Card -->
            <div class="card border-0 shadow-sm rounded-4 flex-grow-1 bg-isnu text-white">
            <div class="card-body p-4 d-flex flex-column justify-content-between" x-data="{
                link: '{{ route('event.presence.show', $event->unique_code) }}',
                copied: false,
                copyLink() {
                    navigator.clipboard.writeText(this.link);
                    this.copied = true;
                    setTimeout(() => this.copied = false, 2500);
                }
            }">
                <div>
                    <span class="badge bg-white text-dark px-3 py-1 rounded-pill fw-bold mb-3">
                        <i class="bi bi-qr-code-scan me-1"></i> LINK UNIK PRESENSI
                    </span>

                    <h5 class="fw-bold text-white mb-2">Presensi Kehadiran</h5>
                    <p class="text-white-50 small mb-4">Bagikan link presensi ini kepada pengurus atau anggota yang hadir.</p>

                    <!-- Status Masa Aktif -->
                    @php $status = $event->presenceStatus(); @endphp
                    <div class="p-3 rounded-3 mb-4 bg-white text-dark shadow-sm">
                        <small class="text-muted d-block fw-semibold mb-1">Status Keaktifan Presensi:</small>
                        @if($status === 'active')
                            <span class="badge bg-success text-white px-3 py-1 rounded-pill mb-2 fw-bold">
                                <i class="bi bi-broadcast me-1"></i> SEDANG AKTIF
                            </span>
                        @elseif($status === 'not_started')
                            <span class="badge bg-warning text-dark px-3 py-1 rounded-pill mb-2 fw-bold">
                                <i class="bi bi-hourglass-split me-1"></i> BELUM DIMULAI
                            </span>
                        @else
                            <span class="badge bg-secondary text-white px-3 py-1 rounded-pill mb-2 fw-bold">
                                <i class="bi bi-clock-history me-1"></i> BERAKHIR
                            </span>
                        @endif

                        <div class="small text-secondary mt-1">
                            <div><strong>Mulai:</strong> {{ $event->presence_start_at->translatedFormat('d M Y H:i') }} WIB</div>
                            <div><strong>Sampai:</strong> {{ $event->presence_end_at->translatedFormat('d M Y H:i') }} WIB</div>
                        </div>
                    </div>

                    <div class="bg-black bg-opacity-25 p-3 rounded-3 mb-3 text-break">
                        <small class="text-white-50 d-block mb-1">URL Presensi:</small>
                        <code class="text-warning small" x-text="link"></code>
                    </div>
                </div>

                <div>
                    <button type="button" @click="copyLink()" class="btn btn-warning w-100 fw-bold rounded-pill py-2 shadow-sm text-dark">
                        <i class="bi" :class="copied ? 'bi-check2-all' : 'bi-clipboard-fill'"></i>
                        <span x-text="copied ? 'Link Berhasil Disalin!' : 'Salin Link Presensi'"></span>
                    </button>
                    <a :href="link" target="_blank" class="btn btn-outline-light w-100 rounded-pill py-2 mt-2 font-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Buka Halaman Presensi
                    </a>
                </div>
            </div>
        </div>
        </div>
    </div>
</div>

<!-- Estimasi Peserta & Daftar Konfirmasi Kehadiran (RSVP) Card -->
<div class="card border-0 shadow-sm rounded-4 mb-4" id="rsvp-section">
    <div class="card-header bg-white border-0 p-3 p-md-4 pb-2 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
        <div>
            <h5 class="fw-bold text-dark m-0">
                <i class="bi bi-calendar2-check-fill text-primary me-2"></i>
                Daftar Konfirmasi Kehadiran / RSVP ({{ $rsvpCounts['total'] }} Responden)
            </h5>
            <small class="text-muted">Rekap konfirmasi peserta sebelum acara untuk estimasi kehadiran</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2">
                <i class="bi bi-check-circle-fill me-1"></i> Akan Hadir: {{ $rsvpCounts['hadir'] }}
            </span>
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-2">
                <i class="bi bi-question-circle-fill me-1"></i> Ragu: {{ $rsvpCounts['ragu'] }}
            </span>
            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-2">
                <i class="bi bi-x-circle-fill me-1"></i> Tidak Hadir: {{ $rsvpCounts['tidak_hadir'] }}
            </span>
        </div>
    </div>

    <!-- Filter Pencarian Nama (Live AJAX) & Export PDF Konfirmasi Kehadiran -->
    <div class="px-3 px-md-4 pb-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-3">
        <div class="flex-grow-1" style="max-width: 420px;">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text"
                       id="rsvpSearchInput"
                       name="rsvp_search"
                       value="{{ $rsvpSearch ?? '' }}"
                       autocomplete="off"
                       class="form-control border-start-0"
                       placeholder="Ketik nama atau no. HP peserta..."
                       aria-label="Cari nama atau no. HP peserta konfirmasi">
                <button type="button"
                        id="rsvpSearchClear"
                        class="btn btn-outline-secondary {{ ($rsvpSearch ?? '') === '' ? 'd-none' : '' }}"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
            @if($canManageEvent && ($unsyncedAttendingRsvpCount ?? 0) > 0)
                <button type="button"
                        class="btn btn-sm btn-isnu-primary rounded-pill px-3 fw-semibold shadow-sm btn-confirm-sync-presence"
                        data-sync-url="{{ route('admin.events.rsvps.sync_presences', $event->id) }}"
                        data-sync-title="Konfirmasi Masukkan ke Presensi"
                        data-sync-target="{{ $unsyncedAttendingRsvpCount }} peserta konfirmasi (Akan Hadir)"
                        data-sync-note="Peserta yang sudah ada di Daftar Presensi tidak akan diduplikasi, dan nomor sertifikat otomatis akan diterbitkan agar peserta dapat mengunduh sertifikat PDF.">
                    <i class="bi bi-person-plus-fill me-1"></i> Masukkan ke Presensi ({{ $unsyncedAttendingRsvpCount }})
                </button>
            @endif
            <a id="rsvpExportPdfBtn"
               data-base-url="{{ route('admin.events.rsvps.export_pdf', $event->id) }}"
               href="{{ route('admin.events.rsvps.export_pdf', array_filter(['id' => $event->id, 'rsvp_search' => ($rsvpSearch ?? '') !== '' ? $rsvpSearch : null, 'rsvp_sort' => $rsvpSort ?? null, 'rsvp_dir' => $rsvpDir ?? null])) }}"
               class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold shadow-sm">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
            </a>
        </div>
    </div>

    <!-- Progress Bar Pencarian AJAX Konfirmasi Kehadiran -->
    <div id="rsvpSearchProgress" class="progress rounded-0 d-none" style="height: 4px;" role="progressbar" aria-label="Memuat data konfirmasi kehadiran">
        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary w-100"></div>
    </div>

    <div class="card-body p-0" id="rsvpTableContainer">
        @include('admin.events.partials.rsvp_table')
    </div>
</div>

<!-- Attendees Presence Table Card -->
<div class="card border-0 shadow-sm rounded-4" id="presence-section">
    <div class="card-header bg-white border-0 p-3 p-md-4 pb-2 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h5 class="fw-bold text-dark m-0"><i class="bi bi-people-fill text-success me-2"></i> Daftar Kehadiran Presensi (<span id="presenceTotalCount">{{ $event->presences_count }}</span> Orang)</h5>
                @if($event->isCertificateDownloadable())
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 small">
                        <i class="bi bi-award-fill text-warning me-1"></i> Sertifikat PDF Siap Diunduh
                    </span>
                @elseif($event->certificate_enabled)
                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-3 py-1 small" title="{{ $event->certificate_unavailable_message }}">
                        <i class="bi bi-clock-history me-1"></i> Sertifikat Tersedia Setelah Acara Selesai
                    </span>
                @else
                    <span class="badge bg-light text-secondary border rounded-pill px-3 py-1 small">
                        Sertifikat Nonaktif
                    </span>
                @endif
            </div>
            <small class="text-muted">Data anggota/pengurus yang telah melakukan presensi kehadiran beserta sertifikat PDF peserta</small>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
            @if($canAddManualPresence)
                <button type="button"
                        id="btnOpenManualPresenceModal"
                        class="btn btn-sm btn-isnu-primary rounded-pill px-3 fw-semibold shadow-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#modalManualPresence">
                    <i class="bi bi-person-plus-fill me-1"></i> Tambah Presensi Manual
                </button>
            @endif
            @if($canManageEvent && ($unsyncedAttendingRsvpCount ?? 0) > 0)
                <button type="button"
                        class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold shadow-sm btn-confirm-sync-presence"
                        data-sync-url="{{ route('admin.events.rsvps.sync_presences', $event->id) }}"
                        data-sync-title="Konfirmasi Impor dari Konfirmasi"
                        data-sync-target="{{ $unsyncedAttendingRsvpCount }} peserta konfirmasi (Akan Hadir)"
                        data-sync-note="Peserta yang sudah ada di Daftar Presensi tidak akan diduplikasi, dan nomor sertifikat otomatis akan diterbitkan agar peserta dapat mengunduh sertifikat PDF.">
                    <i class="bi bi-person-plus-fill me-1"></i> Impor dari Konfirmasi ({{ $unsyncedAttendingRsvpCount }})
                </button>
            @endif
            @if($canPreviewCertificate)
                <button type="button"
                        class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold"
                        data-bs-toggle="modal"
                        data-bs-target="#modalPreviewCertificate">
                    <i class="bi bi-eye-fill me-1"></i> Preview Contoh Sertifikat
                </button>
            @endif
            @if($canManageEvent && $event->presences_count > 0)
                <form action="{{ route('admin.events.certificates.generate', $event->id) }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-isnu-primary rounded-pill px-3 fw-semibold shadow-sm">
                        <i class="bi bi-award-fill me-1"></i> Terbitkan Sertifikat Semua Peserta
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Filter Pencarian Nama (Live AJAX) & Export PDF Daftar Kehadiran -->
    <div class="px-3 px-md-4 pb-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-3">
        <div class="flex-grow-1" style="max-width: 420px;">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text"
                       id="presenceSearchInput"
                       name="presence_search"
                       value="{{ $presenceSearch ?? '' }}"
                       autocomplete="off"
                       class="form-control border-start-0"
                       placeholder="Ketik nama atau no. HP peserta..."
                       aria-label="Cari nama atau no. HP peserta hadir">
                <button type="button"
                        id="presenceSearchClear"
                        class="btn btn-outline-secondary {{ ($presenceSearch ?? '') === '' ? 'd-none' : '' }}"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
            <a id="presenceExportPdfBtn"
               data-base-url="{{ route('admin.events.presences.export_pdf', $event->id) }}"
               href="{{ route('admin.events.presences.export_pdf', array_filter(['id' => $event->id, 'presence_search' => ($presenceSearch ?? '') !== '' ? $presenceSearch : null, 'presence_sort' => $presenceSort ?? null, 'presence_dir' => $presenceDir ?? null])) }}"
               class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold shadow-sm">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
            </a>
        </div>
    </div>

    <!-- Progress Bar Pencarian AJAX Daftar Kehadiran -->
    <div id="presenceSearchProgress" class="progress rounded-0 d-none" style="height: 4px;" role="progressbar" aria-label="Memuat data daftar kehadiran">
        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success w-100"></div>
    </div>

    <!-- Banner Status Input Presensi Manual AJAX -->
    <div id="manualPresenceStatusBanner" class="px-3 px-md-4 pt-3 d-none">
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-0 small d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill fs-5 flex-shrink-0"></i>
            <span id="manualPresenceStatusText" class="flex-grow-1"></span>
            <button type="button" class="btn-close" id="manualPresenceStatusClose" aria-label="Tutup"></button>
        </div>
    </div>

    <div class="card-body p-0" id="presenceTableContainer">
        @include('admin.events.partials.presence_table')
    </div>
</div>

<!-- Modal Edit Event -->
<div class="modal fade" id="modalEditEvent" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-warning text-dark border-0 p-3">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-1"></i> Edit Data Kegiatan & Masa Presensi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.events.update', $event->id) }}" method="POST">
                @csrf
                @method('PUT')
                @php
                    $editEventOwners = $formSections->map(fn($s) => [
                        'key' => 'section:' . $s->id,
                        'name' => $s->name,
                        'programs' => $s->programs->map(fn($p) => [
                            'id' => $p->id,
                            'name' => $p->name,
                            'code' => $p->code,
                        ])->values(),
                    ])->concat($formWorkgroups->map(fn($w) => [
                        'key' => 'workgroup:' . $w->id,
                        'name' => $w->name,
                        'programs' => $w->programs->map(fn($p) => [
                            'id' => $p->id,
                            'name' => $p->name,
                            'code' => $p->code,
                        ])->values(),
                    ]))->values();
                @endphp
                <div class="modal-body p-4" x-data="{
                    method: '{{ $event->method }}',
                    rsvpEnabled: {{ $event->rsvp_enabled ? 'true' : 'false' }},
                    selectedOwnerKey: '{{ $event->owner_key }}',
                    selectedProgramId: '{{ $event->program_id }}',
                    ownersData: {{ Js::from($editEventOwners) }},
                    get filteredPrograms() {
                        if (!this.selectedOwnerKey) {
                            return this.ownersData.flatMap(o => o.programs);
                        }
                        const found = this.ownersData.find(o => o.key === this.selectedOwnerKey);
                        return found ? found.programs : [];
                    }
                }">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Nama Kegiatan <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" value="{{ $event->title }}" required>
                        </div>

                        <!-- Pilihan Seksi / Pokja Pengampu -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Seksi / Bidang / Pokja Pengampu <span class="text-secondary small">(Opsional)</span></label>
                            <select name="owner_key" class="form-select" x-model="selectedOwnerKey" @change="selectedProgramId = ''">
                                <option value="">-- Tanpa Seksi / Pokja Pengampu Khusus --</option>
                                @if($formSections->isNotEmpty())
                                    <optgroup label="Seksi / Bidang">
                                        @foreach($formSections as $sec)
                                            <option value="section:{{ $sec->id }}" {{ $event->owner_key === 'section:' . $sec->id ? 'selected' : '' }}>
                                                [{{ $sec->level }}] {{ $sec->name }} @if($sec->pac) ({{ $sec->pac->display_name }}) @endif
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if($formWorkgroups->isNotEmpty())
                                    <optgroup label="Kelompok Kerja (Pokja)">
                                        @foreach($formWorkgroups as $wg)
                                            <option value="workgroup:{{ $wg->id }}" {{ $event->owner_key === 'workgroup:' . $wg->id ? 'selected' : '' }}>
                                                [Pokja {{ $wg->level }}] {{ $wg->name }} @if($wg->pac) ({{ $wg->pac->display_name }}) @endif
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </div>

                        <!-- Pilihan Program Kerja dari Seksi / Pokja -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Program Kerja Terkait <span class="text-secondary small">(Opsional)</span></label>
                            <select name="program_id" class="form-select" x-model="selectedProgramId">
                                <option value="">-- Tanpa Program Khusus --</option>
                                <template x-for="prog in filteredPrograms" :key="prog.id">
                                    <option :value="prog.id" :selected="prog.id == '{{ $event->program_id }}'" x-text="`[${prog.code || 'PRG'}] ${prog.name}`"></option>
                                </template>
                            </select>
                        </div>

                        <!-- Inputan RAB Kegiatan (Tidak Wajib) -->
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">Rencana Anggaran Biaya (RAB) <span class="text-secondary small fw-normal">(Tidak Wajib)</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                                <input type="number" step="0.01" min="0" name="budget" class="form-control" value="{{ $event->budget }}" placeholder="Contoh: 15000000">
                            </div>
                            <div class="form-text small text-muted">Estimasi total kebutuhan anggaran kegiatan.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Deskripsi Kegiatan</label>
                            <textarea name="description" class="form-control" rows="2">{{ $event->description }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Metode <span class="text-danger">*</span></label>
                            <select name="method" class="form-select" x-model="method" required>
                                <option value="luring">Luring (Offline)</option>
                                <option value="daring">Daring (Online)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Lokasi <span class="text-danger">*</span></label>
                            <input type="text" name="location" class="form-control" value="{{ $event->location }}" required>
                        </div>
                        <div class="col-12" x-show="method === 'daring'">
                            <label class="form-label fw-semibold">Link Meeting Daring</label>
                            <input type="url" name="meeting_link" class="form-control" value="{{ $event->meeting_link }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="date" name="event_date" class="form-control" value="{{ $event->event_date->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" class="form-control" value="{{ $event->start_time }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                            <input type="time" name="end_time" class="form-control" value="{{ $event->end_time }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Waktu Mulai Presensi <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="presence_start_at" class="form-control" value="{{ $event->presence_start_at->format('Y-m-d\TH:i') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Waktu Berakhir Presensi <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="presence_end_at" class="form-control" value="{{ $event->presence_end_at->format('Y-m-d\TH:i') }}" required>
                        </div>

                        <div class="col-12"><hr class="my-1 text-secondary"></div>
                        <div class="col-md-6 d-flex align-items-center">
                            <input type="hidden" name="rsvp_enabled" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="editEventRsvpEnabled" name="rsvp_enabled" value="1" x-model="rsvpEnabled">
                                <label class="form-check-label fw-semibold" for="editEventRsvpEnabled">
                                    Aktifkan Link Konfirmasi Kehadiran (RSVP)
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6" x-show="rsvpEnabled">
                            <label class="form-label fw-semibold">Batas Akhir Konfirmasi <span class="text-secondary small fw-normal">(Opsional)</span></label>
                            <input type="datetime-local" name="rsvp_deadline_at" class="form-control" value="{{ $event->rsvp_deadline_at ? $event->rsvp_deadline_at->format('Y-m-d\TH:i') : '' }}">
                        </div>

                        <div class="col-md-6 d-flex align-items-center">
                            <input type="hidden" name="certificate_enabled" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="editEventCertificateEnabled" name="certificate_enabled" value="1" {{ $event->certificate_enabled ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="editEventCertificateEnabled">
                                    Sediakan Sertifikat Peserta (PDF)
                                </label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status Kegiatan <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="planned" {{ $event->status === 'planned' ? 'selected' : '' }}>Direncana (Mendatang)</option>
                                <option value="completed" {{ $event->status === 'completed' ? 'selected' : '' }}>Terlaksana (Selesai)</option>
                                <option value="cancelled" {{ $event->status === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-bold rounded-pill px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Upload LPJ & Photos -->
<div class="modal fade" id="modalUploadReport" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-success text-white border-0 p-3">
                <h6 class="modal-title fw-bold"><i class="bi bi-cloud-upload-fill me-1"></i> Upload LPJ & Dokumentasi</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.events.upload_report', $event->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">File LPJ / Laporan (PDF)</label>
                        <input type="file" name="lpj_file" class="form-control" accept=".pdf">
                        <div class="form-text small">Format file PDF, maksimal 10MB.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto Dokumentasi Kegiatan</label>
                        <input type="file" name="photos[]" class="form-control" accept="image/jpeg,image/png,image/jpg" multiple>
                        <div class="form-text small">Bisa memilih beberapa foto sekaligus (JPG/PNG, max 5MB/foto).</div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold rounded-pill px-4">Upload Dokumen</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($canManageEvent)
<!-- Modal Tambah Link Pemberitaan Media Online -->
<div class="modal fade" id="modalAddMediaLinks" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white border-0 p-3">
                <h6 class="modal-title fw-bold"><i class="bi bi-newspaper me-1"></i> Tambah Tautan Pemberitaan Media Online</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.events.media_links.store', $event->id) }}" method="POST" x-data="{
                rows: [{ media_name: '', title: '', url: '' }],
                addRow() {
                    this.rows.push({ media_name: '', title: '', url: '' });
                },
                removeRow(idx) {
                    if (this.rows.length > 1) {
                        this.rows.splice(idx, 1);
                    }
                }
            }">
                @csrf
                <div class="modal-body p-4">
                    <p class="text-muted small mb-3">
                        Tambahkan satu atau beberapa tautan pemberitaan dari media online terkait kegiatan ini. Pengisian bersifat opsional.
                    </p>

                    <div class="d-flex flex-column gap-3">
                        <template x-for="(row, idx) in rows" :key="idx">
                            <div class="bg-light border rounded-4 p-3 position-relative">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-primary-subtle text-primary rounded-pill">Media #<span x-text="idx + 1"></span></span>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0" x-show="rows.length > 1" @click="removeRow(idx)">
                                        <i class="bi bi-trash me-1"></i> Hapus Baris
                                    </button>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-5">
                                        <label class="form-label small fw-semibold mb-1">Nama Media <span class="text-muted fw-normal">(Opsional)</span></label>
                                        <input type="text" :name="`media_links[${idx}][media_name]`" x-model="row.media_name" class="form-control form-control-sm" placeholder="Contoh: NU Online, DetikJatim, Kompas">
                                    </div>
                                    <div class="col-md-7">
                                        <label class="form-label small fw-semibold mb-1">Judul Berita <span class="text-muted fw-normal">(Opsional)</span></label>
                                        <input type="text" :name="`media_links[${idx}][title]`" x-model="row.title" class="form-control form-control-sm" placeholder="Contoh: PC ISNU Surabaya Gelar Harlah ke-27">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold mb-1">Link / URL Pemberitaan <span class="text-danger">*</span></label>
                                        <input type="url" :name="`media_links[${idx}][url]`" x-model="row.url" class="form-control form-control-sm" placeholder="https://www.nu.or.id/daerah/..." required>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-3">
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" @click="addRow()">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Media Lain
                        </button>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold rounded-pill px-4">
                        <i class="bi bi-check-lg me-1"></i> Simpan Link Pemberitaan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($canPreviewCertificate)
<!-- Modal Preview Contoh Sertifikat Kegiatan -->
<div class="modal fade" id="modalPreviewCertificate" tabindex="-1" aria-labelledby="modalPreviewCertificateLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-isnu text-white border-0 py-3 px-4">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2 m-0" id="modalPreviewCertificateLabel">
                    <i class="bi bi-award-fill text-warning fs-5"></i>
                    <span>Preview Contoh Sertifikat Kegiatan</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 position-relative" style="min-height: 75vh; background-color: #eef2f0;">
                <div id="certificatePreviewLoading" class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-light bg-opacity-75" style="z-index: 5;">
                    <div class="spinner-border text-success mb-2" role="status">
                        <span class="visually-hidden">Memuat...</span>
                    </div>
                    <small class="text-muted fw-semibold">Menyiapkan pratinjau sertifikat PDF...</small>
                </div>
                <iframe id="certificatePreviewIframe"
                        data-preview-url="{{ route('admin.events.certificate.preview', $event->id) }}"
                        src="about:blank"
                        class="w-100 border-0 d-block"
                        style="height: 75vh; background: #eef2f0;"
                        title="Preview Contoh Sertifikat Kegiatan"></iframe>
            </div>
            <div class="modal-footer bg-light border-0 px-4 py-3 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <small class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    Nama peserta dan nomor sertifikat pada tampilan ini merupakan contoh pratinjau.
                </small>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.events.certificate.preview', $event->id) }}"
                       target="_blank"
                       class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Buka di Tab Baru
                    </a>
                    <a href="{{ route('admin.events.certificate.preview', [$event->id, 'download' => 1]) }}"
                       class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold">
                        <i class="bi bi-download me-1"></i> Unduh Contoh PDF
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('modalPreviewCertificate');
        const iframe = document.getElementById('certificatePreviewIframe');
        const loading = document.getElementById('certificatePreviewLoading');

        if (!modalEl || !iframe) {
            return;
        }

        modalEl.addEventListener('show.bs.modal', function () {
            const url = iframe.getAttribute('data-preview-url');
            if (!url) {
                return;
            }
            if (loading) {
                loading.classList.remove('d-none');
            }
            iframe.src = url + (url.includes('?') ? '&' : '?') + '_t=' + Date.now();
        });

        iframe.addEventListener('load', function () {
            if (iframe.src && iframe.src !== 'about:blank' && loading) {
                loading.classList.add('d-none');
            }
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            iframe.src = 'about:blank';
            if (loading) {
                loading.classList.remove('d-none');
            }
        });
    });
</script>
@endpush
@endif

@if($canManageEvent)
<!-- Modal Konfirmasi Masukkan / Impor Peserta Konfirmasi ke Presensi -->
<div class="modal fade" id="modalConfirmSyncPresence" tabindex="-1" aria-labelledby="modalConfirmSyncPresenceLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-isnu text-white border-0 py-3 px-4">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2 m-0" id="modalConfirmSyncPresenceLabel">
                    <i class="bi bi-person-plus-fill text-warning fs-5"></i>
                    <span id="confirmSyncPresenceTitle">Konfirmasi Masukkan ke Presensi</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="confirmSyncPresenceForm" method="POST" action="">
                @csrf
                <div class="modal-body p-4">
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <div class="bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                            <i class="bi bi-question-circle-fill fs-4"></i>
                        </div>
                        <div>
                            <p class="mb-2 text-dark">
                                Apakah Anda yakin ingin memasukkan <strong id="confirmSyncPresenceTarget">peserta konfirmasi</strong> ke <strong>Daftar Presensi</strong>?
                            </p>
                            <div class="bg-light border rounded-3 p-3 small text-secondary" id="confirmSyncPresenceNote">
                                Nomor sertifikat akan otomatis diterbitkan sehingga peserta dapat mengunduh sertifikat PDF.
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="confirmSyncPresenceSubmitBtn" class="btn btn-sm btn-isnu-primary rounded-pill px-4 fw-bold shadow-sm">
                        <i class="bi bi-check-circle-fill me-1"></i> Ya, Masukkan ke Presensi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($event->lpj_file)
<!-- Modal Preview LPJ PDF -->
<div class="modal fade" id="modalPreviewLpj" tabindex="-1" aria-labelledby="modalPreviewLpjLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-isnu text-white border-0 py-3 px-4">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2 m-0" id="modalPreviewLpjLabel">
                    <i class="bi bi-file-earmark-pdf-fill text-warning fs-5"></i>
                    <span>Pratinjau Laporan Pertanggungjawaban (LPJ)</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0 position-relative" style="min-height: 75vh; background-color: #eef2f0;">
                <div id="lpjPreviewLoading" class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-light bg-opacity-75" style="z-index: 5;">
                    <div class="spinner-border text-success mb-2" role="status">
                        <span class="visually-hidden">Memuat...</span>
                    </div>
                    <small class="text-muted fw-semibold">Memuat pratinjau dokumen LPJ PDF...</small>
                </div>
                <iframe id="lpjPreviewIframe"
                        data-lpj-url="{{ asset('storage/'.$event->lpj_file) }}"
                        src="about:blank"
                        class="w-100 border-0 d-block"
                        style="height: 75vh; background: #eef2f0;"
                        title="Pratinjau LPJ PDF"></iframe>
            </div>
            <div class="modal-footer bg-light border-0 px-4 py-3 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <small class="text-muted">
                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i>
                    Laporan Pertanggungjawaban (LPJ) &mdash; {{ $event->title }}
                </small>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ asset('storage/'.$event->lpj_file) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Tab Baru
                    </a>
                    <a href="{{ asset('storage/'.$event->lpj_file) }}"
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

@if($event->documentation_photos && count($event->documentation_photos) > 0)
<!-- Modal Preview Foto Dokumentasi Kegiatan -->
<div class="modal fade" id="modalPreviewEventPhoto" tabindex="-1" aria-labelledby="modalPreviewEventPhotoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white border-0 py-3 px-4">
                <div class="min-w-0 pe-3">
                    <h6 class="modal-title fw-bold text-truncate m-0" id="modalPreviewEventPhotoLabel">Foto Dokumentasi Kegiatan</h6>
                    <small class="text-white-50" id="eventPhotoPreviewCounter"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0 bg-black position-relative d-flex align-items-center justify-content-center" style="min-height: 50vh;">
                <button type="button"
                        id="eventPhotoPrevBtn"
                        class="btn btn-dark bg-opacity-75 rounded-circle position-absolute start-0 ms-3 d-none"
                        style="width: 40px; height: 40px; z-index: 5;"
                        title="Foto Sebelumnya"
                        aria-label="Foto Sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <img id="eventPhotoPreviewImg" src="" alt="Preview Foto Dokumentasi" class="img-fluid" style="max-height: 75vh;">
                <button type="button"
                        id="eventPhotoNextBtn"
                        class="btn btn-dark bg-opacity-75 rounded-circle position-absolute end-0 me-3 d-none"
                        style="width: 40px; height: 40px; z-index: 5;"
                        title="Foto Berikutnya"
                        aria-label="Foto Berikutnya">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
            <div class="modal-footer bg-dark border-0 py-3 px-4 justify-content-between flex-wrap gap-2">
                <div class="d-flex gap-2">
                    <a id="eventPhotoFullBtn" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light rounded-pill px-3">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Ukuran Penuh
                    </a>
                    <a id="eventPhotoDownloadBtn" href="#" download class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                        <i class="bi bi-download me-1"></i> Unduh Foto
                    </a>
                </div>
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endif

@if($canAddManualPresence)
<!-- Modal Input Presensi Manual (Khusus Anggota / Pengurus Terdaftar SIKAP) -->
<div class="modal fade" id="modalManualPresence" data-bs-backdrop="static" tabindex="-1" aria-labelledby="modalManualPresenceLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-isnu text-white border-0 py-3 px-4">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2 m-0" id="modalManualPresenceLabel">
                    <i class="bi bi-person-plus-fill text-warning fs-5"></i>
                    <span>Tambah Presensi Manual (Anggota / Pengurus SIKAP)</span>
                </h6>
                <button type="button" id="manualPresenceCloseX" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div id="manualPresenceErrorAlert" class="alert alert-danger rounded-3 small d-none mb-3" role="alert"></div>

                <!-- Pencarian Anggota / Pengurus SIKAP berdasarkan Nama -->
                <div class="mb-3">
                    <label for="manualMemberSearchInput" class="form-label fw-semibold small mb-1">
                        Cari Nama Anggota / Pengurus SIKAP
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text"
                               id="manualMemberSearchInput"
                               class="form-control border-start-0"
                               autocomplete="off"
                               placeholder="Ketik nama anggota atau pengurus yang terdaftar di SIKAP..."
                               aria-label="Cari nama anggota atau pengurus SIKAP">
                        <button type="button" id="manualMemberSearchClear" class="btn btn-outline-secondary d-none" title="Hapus pencarian">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <small class="text-muted">Hanya menampilkan anggota terverifikasi dan pengurus yang terdaftar di SIKAP.</small>
                </div>

                <!-- Progress Bar Pencarian AJAX Anggota -->
                <div id="manualMemberSearchProgress" class="progress rounded-pill mb-3 d-none" style="height: 5px;" role="progressbar" aria-label="Mencari anggota SIKAP">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-success w-100"></div>
                </div>

                <!-- Daftar Anggota Terpilih -->
                <div id="manualSelectedWrap" class="mb-3 d-none">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-bold text-success">
                            <i class="bi bi-check2-square me-1"></i> Peserta Terpilih (<span id="manualSelectedCount">0</span>)
                        </small>
                        <button type="button" id="manualClearSelectedBtn" class="btn btn-link btn-sm text-danger p-0 text-decoration-none small">
                            Hapus semua pilihan
                        </button>
                    </div>
                    <div id="manualSelectedChips" class="d-flex flex-wrap gap-2 p-2 bg-success-subtle bg-opacity-50 border border-success-subtle rounded-3"></div>
                </div>

                <!-- Hasil Pencarian Anggota / Pengurus -->
                <div class="border rounded-4 overflow-hidden mb-3" style="max-height: 280px; overflow-y: auto;">
                    <div id="manualMemberResults" class="list-group list-group-flush">
                        <div class="p-4 text-center text-muted small">
                            <i class="bi bi-people fs-3 d-block mb-1 text-secondary"></i>
                            Memuat daftar anggota &amp; pengurus SIKAP...
                        </div>
                    </div>
                </div>

                <!-- Catatan Opsional -->
                <div class="mb-2">
                    <label for="manualPresenceNotes" class="form-label fw-semibold small mb-1">
                        Catatan <span class="text-muted fw-normal">(Opsional)</span>
                    </label>
                    <input type="text"
                           id="manualPresenceNotes"
                           class="form-control form-control-sm"
                           maxlength="255"
                           placeholder="Contoh: Hadir langsung / panitia kegiatan">
                </div>

                <!-- Progress Bar + Spinner Proses Simpan Presensi Manual -->
                <div id="manualSaveProgressWrap" class="mt-3 p-3 rounded-4 border border-success-subtle bg-success-subtle bg-opacity-50 d-none">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="spinner-border spinner-border-sm text-success" role="status" aria-hidden="true"></span>
                        <span class="small fw-semibold text-dark" id="manualSaveStatusText">Menyimpan kehadiran presensi &amp; menerbitkan sertifikat...</span>
                    </div>
                    <div class="progress rounded-pill" style="height: 8px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success w-100" role="progressbar" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted">
                    <i class="bi bi-award-fill text-warning me-1"></i>
                    Nomor sertifikat otomatis diterbitkan jika fitur sertifikat aktif.
                </small>
                <div class="d-flex gap-2">
                    <button type="button" id="manualPresenceCancelBtn" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="button" id="manualPresenceSubmitBtn" class="btn btn-sm btn-isnu-primary rounded-pill px-4 fw-bold shadow-sm" disabled>
                        <i class="bi bi-check-circle-fill me-1"></i>
                        <span id="manualPresenceSubmitLabel">Simpan Presensi</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@if($event->isCertificateDownloadable())
<!-- Modal Preview Sertifikat Peserta (PDF) -->
<div class="modal fade" id="modalPreviewParticipantCertificate" tabindex="-1" aria-labelledby="modalPreviewParticipantCertificateLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-isnu text-white border-0 py-3 px-4">
                <div class="min-w-0 pe-3">
                    <h6 class="modal-title fw-bold text-truncate d-flex align-items-center gap-2 m-0" id="modalPreviewParticipantCertificateLabel">
                        <i class="bi bi-award-fill text-warning fs-5 flex-shrink-0"></i>
                        <span id="participantCertModalName" class="text-truncate">Pratinjau Sertifikat Peserta</span>
                    </h6>
                    <small class="text-white-50 d-block" id="participantCertModalNumber"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0 position-relative" style="min-height: 75vh; background-color: #eef2f0;">
                <div id="participantCertLoading" class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-light bg-opacity-75" style="z-index: 5;">
                    <div class="spinner-border text-success mb-2" role="status">
                        <span class="visually-hidden">Memuat...</span>
                    </div>
                    <small class="text-muted fw-semibold">Menyiapkan pratinjau sertifikat PDF peserta...</small>
                </div>
                <iframe id="participantCertIframe"
                        src="about:blank"
                        class="w-100 border-0 d-block"
                        style="height: 75vh; background: #eef2f0;"
                        title="Pratinjau Sertifikat Peserta"></iframe>
            </div>
            <div class="modal-footer bg-light border-0 px-4 py-3 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <small class="text-muted">
                    <i class="bi bi-patch-check-fill text-success me-1"></i>
                    Sertifikat Resmi Kegiatan &mdash; {{ $event->title }}
                </small>
                <div class="d-flex flex-wrap gap-2">
                    <a id="participantCertNewTabBtn"
                       href="#"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Tab Baru
                    </a>
                    <a id="participantCertDownloadBtn"
                       href="#"
                       class="btn btn-sm btn-success rounded-pill px-3 fw-semibold shadow-sm">
                        <i class="bi bi-download me-1"></i> Unduh Sertifikat (PDF)
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Input Presensi Manual via AJAX (Admin, Ketua, Sekretaris)
        const manualModalEl = document.getElementById('modalManualPresence');
        const manualSearchInput = document.getElementById('manualMemberSearchInput');
        const manualSearchClear = document.getElementById('manualMemberSearchClear');
        const manualSearchProgress = document.getElementById('manualMemberSearchProgress');
        const manualResultsEl = document.getElementById('manualMemberResults');
        const manualSelectedWrap = document.getElementById('manualSelectedWrap');
        const manualSelectedCount = document.getElementById('manualSelectedCount');
        const manualSelectedChips = document.getElementById('manualSelectedChips');
        const manualClearSelectedBtn = document.getElementById('manualClearSelectedBtn');
        const manualNotesInput = document.getElementById('manualPresenceNotes');
        const manualErrorAlert = document.getElementById('manualPresenceErrorAlert');
        const manualSaveProgressWrap = document.getElementById('manualSaveProgressWrap');
        const manualSubmitBtn = document.getElementById('manualPresenceSubmitBtn');
        const manualCancelBtn = document.getElementById('manualPresenceCancelBtn');
        const manualCloseX = document.getElementById('manualPresenceCloseX');
        const manualBanner = document.getElementById('manualPresenceStatusBanner');
        const manualBannerText = document.getElementById('manualPresenceStatusText');
        const manualBannerClose = document.getElementById('manualPresenceStatusClose');

        if (manualBannerClose && manualBanner) {
            manualBannerClose.addEventListener('click', function () {
                manualBanner.classList.add('d-none');
            });
        }

        if (manualModalEl && manualSearchInput && manualResultsEl) {
            const manualModal = bootstrap.Modal.getOrCreateInstance(manualModalEl);
            const searchMembersUrl = @json(route('admin.events.presences.search_members', $event->id));
            const storeManualUrl = @json(route('admin.events.presences.manual_store', $event->id));
            const csrfToken = @json(csrf_token());

            const selectedMembers = new Map();
            let manualSearchTimer = null;
            let manualSearchController = null;
            let lastLoadedMembers = [];
            let isSavingManual = false;

            function escapeHtml(str) {
                const div = document.createElement('div');
                div.textContent = str == null ? '' : String(str);
                return div.innerHTML;
            }

            function renderSelectedChips() {
                const count = selectedMembers.size;
                if (manualSelectedCount) manualSelectedCount.textContent = String(count);
                if (manualSelectedWrap) manualSelectedWrap.classList.toggle('d-none', count === 0);

                if (manualSelectedChips) {
                    manualSelectedChips.innerHTML = '';
                    selectedMembers.forEach(function (member, id) {
                        const chip = document.createElement('span');
                        chip.className = 'badge bg-success text-white rounded-pill px-3 py-2 d-inline-flex align-items-center gap-2';
                        chip.innerHTML = '<span>' + escapeHtml(member.full_name) + '</span>'
                            + '<button type="button" class="btn-close btn-close-white" style="font-size: 0.55rem;" data-remove-member-id="' + id + '" aria-label="Hapus"></button>';
                        manualSelectedChips.appendChild(chip);
                    });
                }

                if (manualSubmitBtn && !isSavingManual) {
                    manualSubmitBtn.disabled = count === 0;
                    manualSubmitBtn.innerHTML = count > 0
                        ? '<i class="bi bi-check-circle-fill me-1"></i> Simpan Presensi (' + count + ')'
                        : '<i class="bi bi-check-circle-fill me-1"></i> Simpan Presensi';
                }
            }

            function renderMemberResults(members) {
                lastLoadedMembers = members;
                if (!members || members.length === 0) {
                    manualResultsEl.innerHTML = '<div class="p-4 text-center text-muted small">'
                        + '<i class="bi bi-person-x fs-3 d-block mb-1 text-secondary"></i>'
                        + 'Tidak ditemukan anggota/pengurus SIKAP yang cocok.'
                        + '</div>';
                    return;
                }

                manualResultsEl.innerHTML = members.map(function (m) {
                    const isSelected = selectedMembers.has(m.id);
                    const roleBadge = m.is_pengurus
                        ? '<span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2 py-1">'
                            + escapeHtml(m.position_title || 'Pengurus') + '</span>'
                        : '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Anggota SIKAP</span>';

                    const rightControl = m.already_present
                        ? '<span class="badge bg-secondary-subtle text-secondary border rounded-pill px-3 py-1 flex-shrink-0"><i class="bi bi-check-circle-fill me-1"></i> Sudah Hadir</span>'
                        : '<button type="button" class="btn btn-sm ' + (isSelected ? 'btn-success' : 'btn-outline-success') + ' rounded-pill px-3 flex-shrink-0 btn-toggle-manual-member" data-member-id="' + m.id + '">'
                            + (isSelected ? '<i class="bi bi-check-lg me-1"></i> Dipilih' : '<i class="bi bi-plus-lg me-1"></i> Pilih')
                            + '</button>';

                    return '<div class="list-group-item d-flex align-items-center justify-content-between gap-2 py-2 px-3 ' + (m.already_present ? 'bg-light opacity-75' : '') + '">'
                        + '<div class="min-w-0">'
                        + '<div class="d-flex flex-wrap align-items-center gap-2">'
                        + '<strong class="text-dark small text-break">' + escapeHtml(m.full_name) + '</strong>'
                        + roleBadge
                        + '</div>'
                        + '<div class="text-muted" style="font-size: 0.78rem;">'
                        + '<code>' + escapeHtml(m.member_number) + '</code> &bull; ' + escapeHtml(m.institution)
                        + '</div>'
                        + '</div>'
                        + rightControl
                        + '</div>';
                }).join('');
            }

            async function fetchManualMembers() {
                const q = manualSearchInput.value.trim();
                if (manualSearchClear) {
                    manualSearchClear.classList.toggle('d-none', q.length === 0);
                }

                if (manualSearchController) {
                    manualSearchController.abort();
                }
                manualSearchController = new AbortController();

                const url = new URL(searchMembersUrl, window.location.origin);
                if (q !== '') {
                    url.searchParams.set('q', q);
                }

                if (manualSearchProgress) manualSearchProgress.classList.remove('d-none');

                try {
                    const resp = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        signal: manualSearchController.signal,
                    });
                    const data = await resp.json();
                    if (!resp.ok || !data.success) {
                        throw new Error(data.message || 'Gagal memuat daftar anggota SIKAP.');
                    }
                    renderMemberResults(data.members || []);
                } catch (err) {
                    if (err.name === 'AbortError') {
                        return;
                    }
                    manualResultsEl.innerHTML = '<div class="p-4 text-center text-danger small">' + escapeHtml(err.message || 'Gagal memuat data.') + '</div>';
                } finally {
                    if (manualSearchController && !manualSearchController.signal.aborted) {
                        if (manualSearchProgress) manualSearchProgress.classList.add('d-none');
                    }
                }
            }

            function setManualSavingState(saving) {
                isSavingManual = saving;
                if (manualSaveProgressWrap) manualSaveProgressWrap.classList.toggle('d-none', !saving);
                if (manualSearchInput) manualSearchInput.disabled = saving;
                if (manualNotesInput) manualNotesInput.disabled = saving;
                if (manualCancelBtn) manualCancelBtn.disabled = saving;
                if (manualCloseX) manualCloseX.disabled = saving;
                if (manualClearSelectedBtn) manualClearSelectedBtn.disabled = saving;

                if (manualSubmitBtn) {
                    manualSubmitBtn.disabled = saving || selectedMembers.size === 0;
                    if (saving) {
                        manualSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menyimpan...';
                    } else {
                        renderSelectedChips();
                    }
                }
            }

            manualModalEl.addEventListener('show.bs.modal', function () {
                selectedMembers.clear();
                manualSearchInput.value = '';
                if (manualNotesInput) manualNotesInput.value = '';
                if (manualErrorAlert) manualErrorAlert.classList.add('d-none');
                setManualSavingState(false);
                renderSelectedChips();
                fetchManualMembers();
            });

            manualSearchInput.addEventListener('input', function () {
                if (manualSearchTimer) clearTimeout(manualSearchTimer);
                if (manualSearchProgress) manualSearchProgress.classList.remove('d-none');
                manualSearchTimer = setTimeout(fetchManualMembers, 280);
            });

            if (manualSearchClear) {
                manualSearchClear.addEventListener('click', function () {
                    manualSearchInput.value = '';
                    manualSearchInput.focus();
                    fetchManualMembers();
                });
            }

            manualResultsEl.addEventListener('click', function (e) {
                if (isSavingManual) return;
                const btn = e.target.closest('.btn-toggle-manual-member');
                if (!btn) return;
                const id = Number(btn.getAttribute('data-member-id'));
                const found = lastLoadedMembers.find((m) => m.id === id);
                if (!found || found.already_present) return;

                if (selectedMembers.has(id)) {
                    selectedMembers.delete(id);
                } else {
                    selectedMembers.set(id, found);
                }
                renderSelectedChips();
                renderMemberResults(lastLoadedMembers);
            });

            if (manualSelectedChips) {
                manualSelectedChips.addEventListener('click', function (e) {
                    if (isSavingManual) return;
                    const removeBtn = e.target.closest('[data-remove-member-id]');
                    if (!removeBtn) return;
                    const id = Number(removeBtn.getAttribute('data-remove-member-id'));
                    selectedMembers.delete(id);
                    renderSelectedChips();
                    renderMemberResults(lastLoadedMembers);
                });
            }

            if (manualClearSelectedBtn) {
                manualClearSelectedBtn.addEventListener('click', function () {
                    if (isSavingManual) return;
                    selectedMembers.clear();
                    renderSelectedChips();
                    renderMemberResults(lastLoadedMembers);
                });
            }

            if (manualSubmitBtn) {
                manualSubmitBtn.addEventListener('click', async function () {
                    if (isSavingManual || selectedMembers.size === 0) return;
                    if (manualErrorAlert) manualErrorAlert.classList.add('d-none');
                    setManualSavingState(true);

                    try {
                        const resp = await fetch(storeManualUrl, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                member_ids: Array.from(selectedMembers.keys()),
                                notes: manualNotesInput ? manualNotesInput.value.trim() : '',
                            }),
                        });

                        const data = await resp.json();
                        if (!resp.ok || !data.success) {
                            let errMsg = data.message || 'Gagal menyimpan presensi manual.';
                            if (data.errors) {
                                const first = Object.values(data.errors).flat();
                                if (first.length > 0) errMsg = first.join(' ');
                            }
                            throw new Error(errMsg);
                        }

                        const pContainer = document.getElementById('presenceTableContainer');
                        if (data.table_html && pContainer) {
                            pContainer.innerHTML = data.table_html;
                        }
                        const pCountEl = document.getElementById('presenceTotalCount');
                        if (pCountEl && typeof data.total_presences !== 'undefined') {
                            pCountEl.textContent = String(data.total_presences);
                        }

                        setManualSavingState(false);
                        manualModal.hide();

                        if (manualBanner && manualBannerText) {
                            manualBannerText.textContent = data.message || 'Presensi manual berhasil ditambahkan.';
                            manualBanner.classList.remove('d-none');
                        }
                    } catch (err) {
                        setManualSavingState(false);
                        if (manualErrorAlert) {
                            manualErrorAlert.textContent = err.message || 'Terjadi kesalahan saat menyimpan presensi.';
                            manualErrorAlert.classList.remove('d-none');
                        }
                    }
                });
            }
        }

        // Preview Modal Sertifikat Peserta (delegasi klik agar tetap aktif setelah AJAX search/sort/pagination)
        const pCertModalEl = document.getElementById('modalPreviewParticipantCertificate');
        const pCertIframe = document.getElementById('participantCertIframe');
        const pCertLoading = document.getElementById('participantCertLoading');
        const pCertName = document.getElementById('participantCertModalName');
        const pCertNumber = document.getElementById('participantCertModalNumber');
        const pCertNewTab = document.getElementById('participantCertNewTabBtn');
        const pCertDownload = document.getElementById('participantCertDownloadBtn');

        if (pCertModalEl && pCertIframe) {
            const pCertModal = bootstrap.Modal.getOrCreateInstance(pCertModalEl);

            document.addEventListener('click', function (e) {
                const trigger = e.target.closest('.btn-preview-participant-cert');
                if (!trigger) {
                    return;
                }
                e.preventDefault();
                const previewUrl = trigger.getAttribute('data-preview-url');
                const downloadUrl = trigger.getAttribute('data-download-url');
                const participantName = trigger.getAttribute('data-participant-name') || 'Peserta';
                const certNum = trigger.getAttribute('data-cert-number') || '-';

                if (pCertName) pCertName.textContent = 'Sertifikat - ' + participantName;
                if (pCertNumber) pCertNumber.textContent = 'Nomor: ' + certNum;
                if (pCertNewTab) pCertNewTab.href = previewUrl || '#';
                if (pCertDownload) pCertDownload.href = downloadUrl || '#';
                if (pCertLoading) pCertLoading.classList.remove('d-none');
                if (previewUrl) {
                    pCertIframe.src = previewUrl + (previewUrl.includes('?') ? '&' : '?') + '_t=' + Date.now();
                }
                pCertModal.show();
            });

            pCertIframe.addEventListener('load', function () {
                if (pCertIframe.src && pCertIframe.src !== 'about:blank' && pCertLoading) {
                    pCertLoading.classList.add('d-none');
                }
            });

            pCertModalEl.addEventListener('hidden.bs.modal', function () {
                pCertIframe.src = 'about:blank';
                if (pCertLoading) pCertLoading.classList.remove('d-none');
            });
        }

        // Preview Modal LPJ PDF
        const lpjModalEl = document.getElementById('modalPreviewLpj');
        const lpjIframe = document.getElementById('lpjPreviewIframe');
        const lpjLoading = document.getElementById('lpjPreviewLoading');
        if (lpjModalEl && lpjIframe) {
            lpjModalEl.addEventListener('show.bs.modal', function () {
                const url = lpjIframe.getAttribute('data-lpj-url');
                if (!url) return;
                if (lpjLoading) lpjLoading.classList.remove('d-none');
                lpjIframe.src = url + (url.includes('?') ? '&' : '?') + '_t=' + Date.now();
            });
            lpjIframe.addEventListener('load', function () {
                if (lpjIframe.src && lpjIframe.src !== 'about:blank' && lpjLoading) {
                    lpjLoading.classList.add('d-none');
                }
            });
            lpjModalEl.addEventListener('hidden.bs.modal', function () {
                lpjIframe.src = 'about:blank';
                if (lpjLoading) lpjLoading.classList.remove('d-none');
            });
        }

        // Preview Modal Foto Dokumentasi (dengan navigasi Prev/Next)
        const photoTriggers = Array.from(document.querySelectorAll('.event-photo-preview-trigger'));
        const photoModalEl = document.getElementById('modalPreviewEventPhoto');
        const photoImg = document.getElementById('eventPhotoPreviewImg');
        const photoTitle = document.getElementById('modalPreviewEventPhotoLabel');
        const photoCounter = document.getElementById('eventPhotoPreviewCounter');
        const photoFullBtn = document.getElementById('eventPhotoFullBtn');
        const photoDownloadBtn = document.getElementById('eventPhotoDownloadBtn');
        const photoPrevBtn = document.getElementById('eventPhotoPrevBtn');
        const photoNextBtn = document.getElementById('eventPhotoNextBtn');

        if (photoModalEl && photoTriggers.length > 0) {
            const photoModal = bootstrap.Modal.getOrCreateInstance(photoModalEl);
            let activePhotoIdx = 0;

            function renderPhotoAt(index) {
                const total = photoTriggers.length;
                activePhotoIdx = (index + total) % total;
                const item = photoTriggers[activePhotoIdx];
                const url = item.getAttribute('data-photo-url') || item.getAttribute('href');
                const title = item.getAttribute('data-photo-title') || 'Foto Dokumentasi Kegiatan';

                if (photoImg) photoImg.src = url;
                if (photoTitle) photoTitle.textContent = title;
                if (photoCounter) photoCounter.textContent = 'Foto ' + (activePhotoIdx + 1) + ' dari ' + total;
                if (photoFullBtn) photoFullBtn.href = url;
                if (photoDownloadBtn) photoDownloadBtn.href = url;

                const showNav = total > 1;
                if (photoPrevBtn) photoPrevBtn.classList.toggle('d-none', !showNav);
                if (photoNextBtn) photoNextBtn.classList.toggle('d-none', !showNav);
            }

            photoTriggers.forEach(function (trigger, idx) {
                trigger.addEventListener('click', function (e) {
                    e.preventDefault();
                    renderPhotoAt(idx);
                    photoModal.show();
                });
            });

            if (photoPrevBtn) {
                photoPrevBtn.addEventListener('click', function () {
                    renderPhotoAt(activePhotoIdx - 1);
                });
            }
            if (photoNextBtn) {
                photoNextBtn.addEventListener('click', function () {
                    renderPhotoAt(activePhotoIdx + 1);
                });
            }

            document.addEventListener('keydown', function (e) {
                if (!photoModalEl.classList.contains('show') || photoTriggers.length <= 1) {
                    return;
                }
                if (e.key === 'ArrowLeft') {
                    renderPhotoAt(activePhotoIdx - 1);
                } else if (e.key === 'ArrowRight') {
                    renderPhotoAt(activePhotoIdx + 1);
                }
            });
        }

        // Popup Modal Konfirmasi Impor / Masukkan ke Presensi (pengganti native confirm)
        const syncModalEl = document.getElementById('modalConfirmSyncPresence');
        const syncForm = document.getElementById('confirmSyncPresenceForm');
        const syncTitle = document.getElementById('confirmSyncPresenceTitle');
        const syncTarget = document.getElementById('confirmSyncPresenceTarget');
        const syncNote = document.getElementById('confirmSyncPresenceNote');
        const syncSubmitBtn = document.getElementById('confirmSyncPresenceSubmitBtn');

        if (syncModalEl && syncForm) {
            const syncModal = bootstrap.Modal.getOrCreateInstance(syncModalEl);

            document.addEventListener('click', function (e) {
                const trigger = e.target.closest('.btn-confirm-sync-presence');
                if (!trigger) {
                    return;
                }
                e.preventDefault();
                syncForm.action = trigger.getAttribute('data-sync-url') || '';
                if (syncTitle) {
                    syncTitle.textContent = trigger.getAttribute('data-sync-title') || 'Konfirmasi Masukkan ke Presensi';
                }
                if (syncTarget) {
                    syncTarget.textContent = trigger.getAttribute('data-sync-target') || 'peserta konfirmasi';
                }
                if (syncNote) {
                    syncNote.textContent = trigger.getAttribute('data-sync-note') || 'Nomor sertifikat akan otomatis diterbitkan sehingga peserta dapat mengunduh sertifikat PDF.';
                }
                if (syncSubmitBtn) {
                    syncSubmitBtn.disabled = false;
                    syncSubmitBtn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Ya, Masukkan ke Presensi';
                }
                syncModal.show();
            });

            syncForm.addEventListener('submit', function () {
                if (syncSubmitBtn) {
                    syncSubmitBtn.disabled = true;
                    syncSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Memproses...';
                }
            });
        }

        // Live AJAX Search + Progress Bar untuk Tabel RSVP & Daftar Kehadiran
        const eventShowBaseUrl = @json(route('admin.events.show', $event->id));

        function setupAjaxTableSearch(config) {
            const input = document.getElementById(config.inputId);
            const clearBtn = document.getElementById(config.clearBtnId);
            const progressEl = document.getElementById(config.progressId);
            const container = document.getElementById(config.containerId);
            const exportBtn = document.getElementById(config.exportBtnId);

            if (!input || !container) {
                return;
            }

            let debounceTimer = null;
            let activeController = null;
            let currentSort = config.initialSort || '';
            let currentDir = config.initialDir || '';

            function updateExportLink(term) {
                if (!exportBtn) {
                    return;
                }
                const base = exportBtn.getAttribute('data-base-url');
                if (!base) {
                    return;
                }
                const url = new URL(base, window.location.origin);
                if (term) {
                    url.searchParams.set(config.queryParam, term);
                }
                if (currentSort) {
                    url.searchParams.set(config.sortParam, currentSort);
                }
                if (currentDir) {
                    url.searchParams.set(config.dirParam, currentDir);
                }
                exportBtn.setAttribute('href', url.toString());
            }

            function toggleClearButton(term) {
                if (!clearBtn) {
                    return;
                }
                clearBtn.classList.toggle('d-none', term.length === 0);
            }

            async function loadTable(customUrl = null) {
                const term = input.value.trim();
                toggleClearButton(term);
                updateExportLink(term);

                if (activeController) {
                    activeController.abort();
                }
                activeController = new AbortController();

                const url = new URL(customUrl || eventShowBaseUrl, window.location.origin);
                url.searchParams.set('ajax_section', config.ajaxSection);
                if (term) {
                    url.searchParams.set(config.queryParam, term);
                } else {
                    url.searchParams.delete(config.queryParam);
                }
                if (currentSort) {
                    url.searchParams.set(config.sortParam, currentSort);
                }
                if (currentDir) {
                    url.searchParams.set(config.dirParam, currentDir);
                }

                if (progressEl) {
                    progressEl.classList.remove('d-none');
                }
                container.style.opacity = '0.55';
                container.style.transition = 'opacity 150ms ease';

                try {
                    const response = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html',
                        },
                        signal: activeController.signal,
                    });

                    if (!response.ok) {
                        throw new Error('Gagal memuat data');
                    }

                    const html = await response.text();
                    container.innerHTML = html;
                } catch (err) {
                    if (err.name === 'AbortError') {
                        return;
                    }
                    console.error('AJAX search error:', err);
                } finally {
                    if (activeController && !activeController.signal.aborted) {
                        if (progressEl) {
                            progressEl.classList.add('d-none');
                        }
                        container.style.opacity = '1';
                    }
                }
            }

            input.addEventListener('input', function () {
                const term = input.value.trim();
                toggleClearButton(term);
                updateExportLink(term);

                if (debounceTimer) {
                    clearTimeout(debounceTimer);
                }
                if (progressEl) {
                    progressEl.classList.remove('d-none');
                }
                debounceTimer = setTimeout(function () {
                    loadTable();
                }, 300);
            });

            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (debounceTimer) {
                        clearTimeout(debounceTimer);
                    }
                    loadTable();
                }
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    input.value = '';
                    input.focus();
                    if (debounceTimer) {
                        clearTimeout(debounceTimer);
                    }
                    loadTable();
                });
            }

            // Delegasi klik pengurutan kolom & paginasi agar berjalan via AJAX dengan progress bar
            container.addEventListener('click', function (e) {
                const sortLink = e.target.closest('a.sortable-col');
                if (sortLink) {
                    e.preventDefault();
                    currentSort = sortLink.getAttribute('data-sort') || '';
                    currentDir = sortLink.getAttribute('data-dir') || 'asc';
                    loadTable();
                    return;
                }

                const pageLink = e.target.closest('.pagination a');
                if (!pageLink || !pageLink.href) {
                    return;
                }
                e.preventDefault();
                loadTable(pageLink.href);
            });
        }

        setupAjaxTableSearch({
            inputId: 'rsvpSearchInput',
            clearBtnId: 'rsvpSearchClear',
            progressId: 'rsvpSearchProgress',
            containerId: 'rsvpTableContainer',
            exportBtnId: 'rsvpExportPdfBtn',
            ajaxSection: 'rsvps',
            queryParam: 'rsvp_search',
            sortParam: 'rsvp_sort',
            dirParam: 'rsvp_dir',
            initialSort: @json($rsvpSort ?? 'confirmed_at'),
            initialDir: @json($rsvpDir ?? 'desc'),
        });

        setupAjaxTableSearch({
            inputId: 'presenceSearchInput',
            clearBtnId: 'presenceSearchClear',
            progressId: 'presenceSearchProgress',
            containerId: 'presenceTableContainer',
            exportBtnId: 'presenceExportPdfBtn',
            ajaxSection: 'presences',
            queryParam: 'presence_search',
            sortParam: 'presence_sort',
            dirParam: 'presence_dir',
            initialSort: @json($presenceSort ?? 'attended_at'),
            initialDir: @json($presenceDir ?? 'desc'),
        });
    });
</script>
@endpush
@endsection
