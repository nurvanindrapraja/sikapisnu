@extends('layouts.admin')

@section('title', $event->title . ' - Detail Kegiatan ISNU')
@section('header_title', 'Detail Kegiatan & Presensi')

@section('content')
@php
    $canManageEvent = auth()->user()->canManageEvent($event);
    $canPreviewCertificate = auth()->user()->canPreviewEventCertificate($event) && $event->certificate_enabled;
    $mediaLinks = is_array($event->media_links) ? $event->media_links : [];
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
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="d-flex flex-wrap gap-1.5 align-items-center mb-2">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                                <i class="bi bi-calendar-event me-1"></i> {{ strtoupper($event->status) }}
                            </span>
                            @if($event->workgroup)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2.5 py-1 rounded-pill">
                                    <i class="bi bi-people-fill me-1"></i> Pokja: {{ $event->workgroup->name }}
                                </span>
                            @elseif($event->section)
                                <span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill">
                                    <i class="bi bi-diagram-2 text-success me-1"></i> Seksi: {{ $event->section->name }}
                                </span>
                            @endif
                            @if($event->program)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill">
                                    <i class="bi bi-card-checklist me-1"></i> Program: {{ $event->program->name }}
                                </span>
                            @endif
                            @if($event->budget !== null)
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-2.5 py-1 rounded-pill">
                                    <i class="bi bi-cash-stack text-warning me-1"></i> RAB: {{ $event->formatted_budget }}
                                </span>
                            @endif
                        </div>
                        <h4 class="fw-bold text-dark m-0">{{ $event->title }}</h4>
                    </div>
                    @if($canManageEvent)
                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalEditEvent">
                        <i class="bi bi-pencil-square me-1"></i> Edit Kegiatan
                    </button>
                    @endif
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
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-dark m-0"><i class="bi bi-folder-symlink-fill text-success me-2"></i> Laporan (LPJ) & Foto Dokumentasi</h6>
                        @if($canManageEvent)
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalUploadReport">
                            <i class="bi bi-cloud-upload-fill me-1"></i> Upload LPJ / Foto
                        </button>
                        @endif
                    </div>

                    <!-- LPJ PDF File -->
                    <div class="mb-3">
                        @if($event->lpj_file)
                            <div class="d-flex align-items-center justify-content-between bg-success-subtle p-3 rounded-3 border border-success-subtle">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-file-earmark-pdf-fill text-danger fs-3"></i>
                                    <div>
                                        <strong class="d-block text-dark">Laporan Pertanggungjawaban (LPJ).pdf</strong>
                                        <small class="text-success">File LPJ Resmi Tersimpan</small>
                                    </div>
                                </div>
                                <a href="{{ asset('storage/'.$event->lpj_file) }}" target="_blank" class="btn btn-sm btn-success rounded-pill px-3">
                                    <i class="bi bi-download me-1"></i> Unduh LPJ PDF
                                </a>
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
                                        <a href="{{ asset('storage/'.$photo) }}" target="_blank">
                                            <img src="{{ asset('storage/'.$photo) }}" alt="Dokumentasi" class="img-fluid rounded-3 object-fit-cover shadow-sm w-100" style="height: 100px;">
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
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1">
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

    <!-- RSVP & Presence Link Cards -->
    <div class="col-lg-4">
        <div class="d-flex flex-column gap-4 h-100">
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
                        <div class="p-2.5 rounded-3 mb-3 bg-white text-dark shadow-sm small">
                            <div class="d-flex justify-content-between align-items-center">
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
                                <div class="text-secondary mt-1" style="font-size: 0.78rem;">
                                    <strong>Batas Akhir:</strong> {{ $event->rsvp_deadline_at->translatedFormat('d M Y H:i') }} WIB
                                </div>
                            @endif
                        </div>

                        <div class="bg-black bg-opacity-25 p-2.5 rounded-3 mb-3 text-break">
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
                            <span class="badge bg-success text-white px-2.5 py-1 rounded-pill mb-2 fw-bold">
                                <i class="bi bi-broadcast me-1"></i> SEDANG AKTIF
                            </span>
                        @elseif($status === 'not_started')
                            <span class="badge bg-warning text-dark px-2.5 py-1 rounded-pill mb-2 fw-bold">
                                <i class="bi bi-hourglass-split me-1"></i> BELUM DIMULAI
                            </span>
                        @else
                            <span class="badge bg-secondary text-white px-2.5 py-1 rounded-pill mb-2 fw-bold">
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
    <div class="card-header bg-white border-0 p-3 p-md-4 pb-2 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
        <div>
            <h5 class="fw-bold text-dark m-0">
                <i class="bi bi-calendar2-check-fill text-primary me-2"></i>
                Daftar Konfirmasi Kehadiran / RSVP ({{ $rsvpCounts['total'] }} Responden)
            </h5>
            <small class="text-muted">Rekap konfirmasi peserta sebelum acara untuk estimasi kehadiran</small>
        </div>
        <div class="d-flex flex-wrap gap-1.5">
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1.5">
                <i class="bi bi-check-circle-fill me-1"></i> Akan Hadir: {{ $rsvpCounts['hadir'] }}
            </span>
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5 py-1.5">
                <i class="bi bi-question-circle-fill me-1"></i> Ragu: {{ $rsvpCounts['ragu'] }}
            </span>
            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1.5">
                <i class="bi bi-x-circle-fill me-1"></i> Tidak Hadir: {{ $rsvpCounts['tidak_hadir'] }}
            </span>
        </div>
    </div>

    <!-- Filter Pencarian Nama & Export PDF Konfirmasi Kehadiran -->
    <div class="px-3 px-md-4 pb-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
        <form action="{{ route('admin.events.show', $event->id) }}#rsvp-section" method="GET" class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 420px;">
            @if(($presenceSearch ?? '') !== '')
                <input type="hidden" name="presence_search" value="{{ $presenceSearch }}">
            @endif
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text"
                       name="rsvp_search"
                       value="{{ $rsvpSearch ?? '' }}"
                       class="form-control border-start-0"
                       placeholder="Cari nama peserta konfirmasi..."
                       aria-label="Cari nama peserta konfirmasi">
                @if(($rsvpSearch ?? '') !== '')
                    <a href="{{ route('admin.events.show', array_filter(['id' => $event->id, 'presence_search' => ($presenceSearch ?? '') !== '' ? $presenceSearch : null])) }}#rsvp-section"
                       class="btn btn-outline-secondary"
                       title="Reset pencarian">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
                <button type="submit" class="btn btn-primary fw-semibold px-3">Cari</button>
            </div>
        </form>
        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
            <a href="{{ route('admin.events.rsvps.export_pdf', array_filter(['id' => $event->id, 'rsvp_search' => ($rsvpSearch ?? '') !== '' ? $rsvpSearch : null])) }}"
               class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold shadow-sm">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
            </a>
        </div>
    </div>

    <div class="card-body p-0">
        <!-- Desktop Table View (>= 768px) -->
        <div class="d-none d-md-block table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nama Peserta</th>
                        <th>Status Konfirmasi</th>
                        <th>No. WhatsApp / HP</th>
                        <th>Institusi / PAC</th>
                        <th>Catatan</th>
                        <th>Waktu Konfirmasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rsvps as $index => $r)
                        <tr>
                            <td>{{ $rsvps->firstItem() + $index }}</td>
                            <td>
                                <strong class="d-block text-dark">{{ $r->name }}</strong>
                                @if($r->member)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 rounded-pill">Anggota SIKAP</span>
                                @else
                                    <span class="badge bg-light text-secondary border px-2 py-0.5 rounded-pill">Tamu / Umum</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $r->status_badge_class }} rounded-pill px-2.5 py-1">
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-calendar2-x fs-2 d-block mb-2 text-secondary"></i>
                                @if(($rsvpSearch ?? '') !== '')
                                    Tidak ditemukan peserta konfirmasi kehadiran dengan nama "<strong>{{ $rsvpSearch }}</strong>".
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
                <div class="card border rounded-4 shadow-sm bg-white">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <h6 class="fw-bold text-dark mb-0 text-break">{{ $r->name }}</h6>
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
                        <div class="bg-light rounded-3 p-2.5 small">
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
                    </div>
                </div>
            @empty
                <div class="text-center py-4 text-muted bg-light rounded-4">
                    <i class="bi bi-calendar2-x fs-2 d-block mb-2 text-secondary"></i>
                    @if(($rsvpSearch ?? '') !== '')
                        Tidak ditemukan peserta konfirmasi kehadiran dengan nama "<strong>{{ $rsvpSearch }}</strong>".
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
    </div>
</div>

<!-- Attendees Presence Table Card -->
<div class="card border-0 shadow-sm rounded-4" id="presence-section">
    <div class="card-header bg-white border-0 p-3 p-md-4 pb-2 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h5 class="fw-bold text-dark m-0"><i class="bi bi-people-fill text-success me-2"></i> Daftar Kehadiran Presensi ({{ $event->presences_count }} Orang)</h5>
                @if($event->isCertificateDownloadable())
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 small">
                        <i class="bi bi-award-fill text-warning me-1"></i> Sertifikat PDF Siap Diunduh
                    </span>
                @elseif($event->certificate_enabled)
                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2.5 py-1 small" title="{{ $event->certificate_unavailable_message }}">
                        <i class="bi bi-clock-history me-1"></i> Sertifikat Tersedia Setelah Acara Selesai
                    </span>
                @else
                    <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1 small">
                        Sertifikat Nonaktif
                    </span>
                @endif
            </div>
            <small class="text-muted">Data anggota/pengurus yang telah melakukan presensi kehadiran beserta sertifikat PDF peserta</small>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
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

    <!-- Filter Pencarian Nama & Export PDF Daftar Kehadiran -->
    <div class="px-3 px-md-4 pb-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
        <form action="{{ route('admin.events.show', $event->id) }}#presence-section" method="GET" class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 420px;">
            @if(($rsvpSearch ?? '') !== '')
                <input type="hidden" name="rsvp_search" value="{{ $rsvpSearch }}">
            @endif
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text"
                       name="presence_search"
                       value="{{ $presenceSearch ?? '' }}"
                       class="form-control border-start-0"
                       placeholder="Cari nama peserta hadir..."
                       aria-label="Cari nama peserta hadir">
                @if(($presenceSearch ?? '') !== '')
                    <a href="{{ route('admin.events.show', array_filter(['id' => $event->id, 'rsvp_search' => ($rsvpSearch ?? '') !== '' ? $rsvpSearch : null])) }}#presence-section"
                       class="btn btn-outline-secondary"
                       title="Reset pencarian">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
                <button type="submit" class="btn btn-success fw-semibold px-3">Cari</button>
            </div>
        </form>
        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
            <a href="{{ route('admin.events.presences.export_pdf', array_filter(['id' => $event->id, 'presence_search' => ($presenceSearch ?? '') !== '' ? $presenceSearch : null])) }}"
               class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold shadow-sm">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
            </a>
        </div>
    </div>

    <div class="card-body p-0">
        <!-- Desktop Table View (>= 768px) -->
        <div class="d-none d-md-block table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nama Peserta</th>
                        <th>NIK / No. Anggota</th>
                        <th>No. WhatsApp / HP</th>
                        <th>Institusi / PAC</th>
                        <th>Waktu Presensi</th>
                        <th>Sertifikat (PDF)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($presences as $index => $p)
                        <tr>
                            <td>{{ $presences->firstItem() + $index }}</td>
                            <td>
                                <strong class="d-block text-dark">{{ $p->name }}</strong>
                                @if($p->member)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 rounded-pill">Anggota SIKAP</span>
                                @else
                                    <span class="badge bg-light text-secondary border px-2 py-0.5 rounded-pill">Tamu / Umum</span>
                                @endif
                            </td>
                            <td><code>{{ $p->nik_or_member_number ?: '-' }}</code></td>
                            <td>{{ $p->phone ?: '-' }}</td>
                            <td><span class="fw-semibold text-dark">{{ $p->institution_or_pac ?: '-' }}</span></td>
                            <td>
                                <strong class="d-block text-dark">{{ $p->attended_at->translatedFormat('d M Y') }}</strong>
                                <small class="text-muted"><i class="bi bi-clock me-1"></i> {{ $p->attended_at->format('H:i:s') }} WIB</small>
                            </td>
                            <td>
                                @if($p->certificate_number)
                                    <code class="d-block small text-success mb-1">{{ $p->certificate_number }}</code>
                                @endif
                                @if($event->isCertificateDownloadable())
                                    <a href="{{ route('admin.events.presences.certificate', [$event->id, $p->id]) }}" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-1 fw-semibold" title="Unduh Sertifikat PDF">
                                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Unduh PDF
                                    </a>
                                @elseif($event->certificate_enabled)
                                    <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1 small" title="{{ $event->certificate_unavailable_message }}">
                                        <i class="bi bi-lock-fill me-1"></i> Menunggu Acara Selesai
                                    </span>
                                @else
                                    <span class="text-muted small">Nonaktif</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary"></i>
                                @if(($presenceSearch ?? '') !== '')
                                    Tidak ditemukan peserta hadir dengan nama "<strong>{{ $presenceSearch }}</strong>".
                                @else
                                    Belum ada data presensi yang masuk.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Card View (< 768px) -->
        <div class="d-md-none p-3 d-flex flex-column gap-3">
            @forelse($presences as $index => $p)
                <div class="card border rounded-4 shadow-sm bg-white">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <h6 class="fw-bold text-dark mb-0 text-break">{{ $p->name }}</h6>
                                <code class="small">{{ $p->nik_or_member_number ?: '-' }}</code>
                            </div>
                            @if($p->member)
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill flex-shrink-0">Anggota SIKAP</span>
                            @else
                                <span class="badge bg-light text-secondary border rounded-pill flex-shrink-0">Tamu / Umum</span>
                            @endif
                        </div>
                        <div class="bg-light rounded-3 p-2.5 small mb-2.5">
                            <div class="d-flex justify-content-between gap-2 mb-1">
                                <span class="text-muted">Institusi / PAC:</span>
                                <span class="fw-semibold text-dark text-end">{{ $p->institution_or_pac ?: '-' }}</span>
                            </div>
                            <div class="d-flex justify-content-between gap-2 mb-1">
                                <span class="text-muted">No. HP / WA:</span>
                                <span class="text-dark text-end">{{ $p->phone ?: '-' }}</span>
                            </div>
                            <div class="d-flex justify-content-between gap-2 mb-1">
                                <span class="text-muted">Waktu Hadir:</span>
                                <span class="fw-semibold text-dark text-end">{{ $p->attended_at->translatedFormat('d M Y') }}, {{ $p->attended_at->format('H:i:s') }} WIB</span>
                            </div>
                            @if($p->certificate_number)
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="text-muted">No. Sertifikat:</span>
                                    <code class="text-success text-end">{{ $p->certificate_number }}</code>
                                </div>
                            @endif
                        </div>
                        @if($event->isCertificateDownloadable())
                            <a href="{{ route('admin.events.presences.certificate', [$event->id, $p->id]) }}" class="btn btn-sm btn-outline-success rounded-pill w-100 fw-semibold">
                                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Unduh Sertifikat (PDF)
                            </a>
                        @elseif($event->certificate_enabled)
                            <div class="text-center text-muted small bg-light rounded-pill py-1.5 px-2 border">
                                <i class="bi bi-lock-fill me-1"></i> Sertifikat tersedia setelah acara selesai
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted bg-light rounded-4">
                    <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary"></i>
                    @if(($presenceSearch ?? '') !== '')
                        Tidak ditemukan peserta hadir dengan nama "<strong>{{ $presenceSearch }}</strong>".
                    @else
                        Belum ada data presensi yang masuk.
                    @endif
                </div>
            @endforelse
        </div>

        <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 px-3 pb-3">
            <div class="small text-muted">
                Menampilkan {{ $presences->firstItem() ?? 0 }} - {{ $presences->lastItem() ?? 0 }} dari total {{ $presences->total() }} Peserta Presensi
            </div>
            <div>
                {{ $presences->links() }}
            </div>
        </div>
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
@endsection
