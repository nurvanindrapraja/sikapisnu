@extends('layouts.app')

@section('title', 'Verifikasi Sertifikat - ' . $presence->certificate_number)

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-md-9">
            <div class="text-center mb-4">
                <img src="{{ asset('images/logo_isnu.png') }}" alt="Logo ISNU" style="height: 64px;" class="mb-2">
                <h5 class="fw-bold text-success m-0">VERIFIKASI SERTIFIKAT KEGIATAN</h5>
                <small class="text-muted">SIKAP ISNU Kota Surabaya</small>
            </div>

            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-header bg-isnu text-white text-center p-4">
                    <span class="badge bg-white text-success px-3 py-1.5 rounded-pill fw-bold mb-2 shadow-sm">
                        <i class="bi bi-patch-check-fill me-1"></i> SERTIFIKAT TERVERIFIKASI ASLI
                    </span>
                    <h4 class="fw-bold text-white mb-1">{{ $presence->name }}</h4>
                    <div class="small text-white-50">Nomor: <strong class="text-warning">{{ $presence->certificate_number }}</strong></div>
                </div>

                <div class="card-body p-4 p-md-5">
                    <div class="bg-light rounded-4 p-3 p-md-4 border mb-4">
                        <div class="row g-3 small">
                            <div class="col-sm-4 text-muted fw-semibold">Nama Peserta</div>
                            <div class="col-sm-8 fw-bold text-dark">{{ $presence->name }}</div>

                            @if($presence->institution_or_pac)
                                <div class="col-sm-4 text-muted fw-semibold">Institusi / PAC</div>
                                <div class="col-sm-8 text-dark">{{ $presence->institution_or_pac }}</div>
                            @endif

                            <div class="col-sm-4 text-muted fw-semibold">Nama Kegiatan</div>
                            <div class="col-sm-8 fw-bold text-success">{{ $event->title }}</div>

                            <div class="col-sm-4 text-muted fw-semibold">Penyelenggara</div>
                            <div class="col-sm-8 text-dark fw-semibold">{{ $organizer_name }}</div>

                            <div class="col-sm-4 text-muted fw-semibold">Tanggal Pelaksanaan</div>
                            <div class="col-sm-8 text-dark">{{ $formattedEventDate }}</div>

                            <div class="col-sm-4 text-muted fw-semibold">Lokasi / Metode</div>
                            <div class="col-sm-8 text-dark">{{ ucfirst($event->method) }} - {{ $event->location }}</div>

                            <div class="col-sm-4 text-muted fw-semibold">Penandatangan</div>
                            <div class="col-sm-8 text-dark">
                                <div>{{ $chairman_label }}: <strong>{{ $chairman_name }}</strong></div>
                                <div>{{ $secretary_label }}: <strong>{{ $secretary_name }}</strong></div>
                            </div>
                        </div>
                    </div>

                    @if($event->isCertificateDownloadable())
                        <div class="text-center">
                            <a href="{{ route('event.certificate.download', $presence->certificate_token) }}" class="btn btn-isnu-primary rounded-pill px-4 py-2.5 fw-bold shadow-sm">
                                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Unduh Sertifikat (PDF)
                            </a>
                        </div>
                    @elseif($event->certificate_enabled)
                        <div class="alert alert-warning rounded-3 small text-center mb-0">
                            <i class="bi bi-clock-history me-1"></i> {{ $event->certificate_unavailable_message }}
                        </div>
                    @endif
                </div>

                <div class="card-footer bg-light border-0 text-center p-3 small text-muted">
                    &copy; {{ date('Y') }} PC ISNU Kota Surabaya. Dokumen tervalidasi secara elektronik.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
