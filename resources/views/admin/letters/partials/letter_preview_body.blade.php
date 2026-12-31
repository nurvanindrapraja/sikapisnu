<style>
    .letter-preview-body table {
        width: 100%;
        margin: 12px 0;
        border-collapse: collapse;
    }
    .letter-preview-body table.table-bordered,
    .letter-preview-body table[border="1"] {
        border: 1px solid #333;
    }
    .letter-preview-body table.table-bordered th,
    .letter-preview-body table.table-bordered td,
    .letter-preview-body table[border="1"] th,
    .letter-preview-body table[border="1"] td {
        border: 1px solid #333;
        padding: 6px 10px;
    }
    .letter-preview-body table.table-bordered th,
    .letter-preview-body table[border="1"] th {
        background-color: #f1f5f9;
        font-weight: 600;
    }
    .letter-preview-body table.table-borderless,
    .letter-preview-body table[border="0"],
    .letter-preview-body table:not(.table-bordered):not([border="1"]) {
        border: none;
    }
    .letter-preview-body table.table-borderless th,
    .letter-preview-body table.table-borderless td,
    .letter-preview-body table[border="0"] th,
    .letter-preview-body table[border="0"] td,
    .letter-preview-body table:not(.table-bordered):not([border="1"]) th,
    .letter-preview-body table:not(.table-bordered):not([border="1"]) td {
        border: none;
        padding: 4px 8px;
        vertical-align: top;
    }
</style>

@if($letter->isUndanganVip())
    @include('admin.letters.partials.vip_preview_body', ['letter' => $letter])
@else
<!-- Kop Surat Resmi ISNU -->
<div class="d-flex align-items-center mb-4 overflow-hidden shadow-sm" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
    <!-- Logo ISNU -->
    <div class="p-2 flex-shrink-0 text-center" style="width: 95px;">
        <img src="{{ asset('images/kop_logo_isnu.jpeg') }}" alt="Logo ISNU" style="width: 78px; height: auto;" class="img-fluid">
    </div>
    <!-- Banner Biru Muda Lembut -->
    <div class="flex-grow-1 p-3 ps-3 text-dark" style="background-color: #94b3d6; border-bottom-left-radius: 18px; font-family: 'Trebuchet MS', 'Plus Jakarta Sans', sans-serif;">
        @if($letter->isLevelPac())
            <div class="fw-normal text-uppercase text-dark" style="font-size: 0.95rem; letter-spacing: 0.8px; line-height: 1.1; margin-bottom: 2px;">
                PIMPINAN ANAK CABANG
            </div>
            <div class="fw-bold text-uppercase text-dark" style="font-size: 1.25rem; line-height: 1.1; letter-spacing: -0.2px;">
                IKATAN SARJANA NAHDLATUL ULAMA
            </div>
            <div class="fw-bold text-uppercase text-dark" style="font-size: 1.25rem; line-height: 1.1; letter-spacing: -0.2px; margin-bottom: 5px;">
                KECAMATAN {{ strtoupper($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? 'SURABAYA')) }}
            </div>
        @else
            <div class="fw-normal text-uppercase text-dark" style="font-size: 1.05rem; letter-spacing: 0.8px; line-height: 1.1; margin-bottom: 2px;">
                PIMPINAN CABANG
            </div>
            <div class="fw-bold text-uppercase text-dark" style="font-size: 1.4rem; line-height: 1.1; letter-spacing: -0.2px;">
                IKATAN SARJANA NAHDLATUL
            </div>
            <div class="fw-bold text-uppercase text-dark" style="font-size: 1.4rem; line-height: 1.1; letter-spacing: -0.2px; margin-bottom: 5px;">
                ULAMA KOTA SURABAYA
            </div>
        @endif
        <div style="font-size: 0.82rem; color: #111; line-height: 1.3;">
            Jalan Bubutan VI/2 Surabaya, HP: +6281330278721, +6281334300341
        </div>
        <div style="font-size: 0.82rem; color: #111; line-height: 1.3;">
            Email: <a href="mailto:isnukotasurabaya@gmail.com" class="text-primary text-decoration-underline">isnukotasurabaya@gmail.com</a>, Website: <a href="https://www.isnusurabaya.or.id" target="_blank" class="text-primary text-decoration-underline">https://www.isnusurabaya.or.id</a>
        </div>
    </div>
    <!-- Strip Hijau Tua Kanan -->
    <div class="flex-shrink-0" style="width: 16px; align-self: stretch; background-color: #006837;">
    </div>
</div>

<style>
    .letter-preview-body table {
        width: 100%;
        margin: 12px 0;
        border-collapse: collapse;
    }
    .letter-preview-body table.table-bordered,
    .letter-preview-body table[border="1"] {
        border: 1px solid #333;
    }
    .letter-preview-body table.table-bordered th,
    .letter-preview-body table.table-bordered td,
    .letter-preview-body table[border="1"] th,
    .letter-preview-body table[border="1"] td {
        border: 1px solid #333;
        padding: 6px 10px;
    }
    .letter-preview-body table.table-bordered th,
    .letter-preview-body table[border="1"] th {
        background-color: #f1f5f9;
        font-weight: 600;
    }
    .letter-preview-body table.table-borderless,
    .letter-preview-body table[border="0"],
    .letter-preview-body table:not(.table-bordered):not([border="1"]) {
        border: none;
    }
    .letter-preview-body table.table-borderless th,
    .letter-preview-body table.table-borderless td,
    .letter-preview-body table[border="0"] th,
    .letter-preview-body table[border="0"] td,
    .letter-preview-body table:not(.table-bordered):not([border="1"]) th,
    .letter-preview-body table:not(.table-bordered):not([border="1"]) td {
        border: none;
        padding: 4px 8px;
        vertical-align: top;
    }
</style>

@if($letter->isMandat())
    <!-- Layout Khusus SURAT MANDAT -->
    <div class="text-center mb-4">
        <h4 class="fw-bold text-uppercase text-decoration-underline mb-1" style="font-family: 'Times New Roman', Times, serif; letter-spacing: 1.5px;">SURAT MANDAT</h4>
        <div class="font-monospace text-dark fw-medium small">Nomor : {{ $letter->formatted_letter_number }}</div>
    </div>

    <p class="mb-3 text-justify" style="line-height: 1.7;">
        Yang bertandatangan dibawah ini adalah Pengurus {{ $letter->isLevelPac() ? 'Pimpinan Anak Cabang Ikatan Sarjana Nahdlatul Ulama (PAC ISNU) Kecamatan ' . ($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? '')) : 'Pimpinan Cabang Ikatan Sarjana Nahdlatul Ulama (PC ISNU) Kota Surabaya' }} merekomendasikan kepada:
    </p>

    <div class="p-3 bg-light rounded-3 mb-3 letter-preview-body text-justify" style="line-height: 1.7;">
        @if(str_contains((string) $letter->isi_surat, '<') && str_contains((string) $letter->isi_surat, '>'))
            {!! $letter->isi_surat !!}
        @else
            {!! nl2br(e((string) $letter->isi_surat)) !!}
        @endif
    </div>

    <p class="mb-3 text-justify" style="line-height: 1.7;">
        Untuk mendaftar dan mengikuti kegiatan <strong>{{ $letter->kegiatan }}</strong> pada tanggal <strong>{{ $letter->tanggal_pelaksanaan }}</strong> di <strong>{{ $letter->lokasi_pelaksanaan }}</strong>.
    </p>

    <p class="mb-4 text-justify" style="line-height: 1.7;">
        Demikian surat mandat ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya.
    </p>

    <div class="text-end text-muted small mb-3">
        {{ $letter->kota_asal ?? 'Surabaya' }}, {{ $letter->formatted_date_letter }}
    </div>
@elseif($letter->isRekomendasi())
    <!-- Layout Khusus SURAT REKOMENDASI -->
    <div class="text-center mb-4">
        <h4 class="fw-bold text-uppercase text-decoration-underline mb-1" style="font-family: 'Times New Roman', Times, serif; letter-spacing: 1.5px;">SURAT REKOMENDASI</h4>
        <div class="font-monospace text-dark fw-medium small">Nomor : {{ $letter->formatted_letter_number }}</div>
    </div>

    <p class="mb-3 text-justify" style="line-height: 1.7;">
        Yang bertandatangan dibawah ini adalah Pengurus {{ $letter->isLevelPac() ? 'Pimpinan Anak Cabang Ikatan Sarjana Nahdlatul Ulama (PAC ISNU) Kecamatan ' . ($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? '')) : 'Pimpinan Cabang Ikatan Sarjana Nahdlatul Ulama (PC ISNU) Kota Surabaya' }} merekomendasikan kepada:
    </p>

    <div class="p-3 bg-light rounded-3 mb-3 letter-preview-body text-justify" style="line-height: 1.7;">
        @if(str_contains((string) $letter->isi_surat, '<') && str_contains((string) $letter->isi_surat, '>'))
            {!! $letter->isi_surat !!}
        @else
            {!! nl2br(e((string) $letter->isi_surat)) !!}
        @endif
    </div>

    <p class="mb-4 text-justify" style="line-height: 1.7;">
        Demikian surat rekomendasi ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya.
    </p>

    <div class="text-end text-muted small mb-3">
        {{ $letter->kota_asal ?? 'Surabaya' }}, {{ $letter->formatted_date_letter }}
    </div>
@else
    <!-- Layout Standar SURAT DINAS / SURAT BIASA -->
    <div class="row mb-4">
        <div class="col-md-7">
            <table class="table table-sm table-borderless mb-0">
                <tr>
                    <td style="width: 25%;" class="text-muted">Nomor</td>
                    <td style="width: 5%;">:</td>
                    <td><strong>{{ $letter->formatted_letter_number }}</strong></td>
                </tr>
                <tr>
                    <td class="text-muted">Lampiran</td>
                    <td>:</td>
                    <td>
                        <span>{{ $letter->lampiran ?: '-' }}</span>
                    </td>
                </tr>
                <tr>
                    <td class="text-muted">Perihal</td>
                    <td>:</td>
                    <td><strong>{{ $letter->perihal }}</strong></td>
                </tr>
            </table>
        </div>
        <div class="col-md-5 text-md-end text-muted small pt-1">
            {{ $letter->kota_asal ?? 'Surabaya' }}, {{ $letter->formatted_date_letter }}
        </div>
    </div>

    <!-- Penerima -->
    <div class="mb-4">
        <div class="text-muted small">Kepada Yang Terhormat:</div>
        <div class="fw-bold fs-6">{{ $letter->tujuan_surat }}</div>
        <div class="text-muted small">di - {{ $letter->kota_tujuan ?? 'Surabaya' }}</div>
    </div>

    <!-- Salam & Isi -->
    <div class="fst-italic fw-semibold text-dark mb-3">
        Assalamu'alaikum Warahmatullahi Wabarakatuh
    </div>

    <div class="p-3 bg-light rounded-3 mb-4 text-justify letter-preview-body" style="line-height: 1.7;">
        @if(str_contains((string) $letter->isi_surat, '<') && str_contains((string) $letter->isi_surat, '>'))
            {!! $letter->isi_surat !!}
        @else
            {!! nl2br(e((string) $letter->isi_surat)) !!}
        @endif
    </div>

    <div class="fst-italic fw-semibold text-dark mb-5">
        Wallahul Muwaffiq Ila Aqwamith Thariq<br>
        Wassalamu'alaikum Warahmatullahi Wabarakatuh
    </div>
@endif

<!-- Blok Tanda Tangan 2 Kolom -->
<div class="text-center fw-bold mb-4">
    @if($letter->isLevelPac())
        PIMPINAN ANAK CABANG<br>
        IKATAN SARJANA NAHDLATUL ULAMA KECAMATAN {{ strtoupper($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? 'SURABAYA')) }}
    @else
        PIMPINAN CABANG<br>
        IKATAN SARJANA NAHDLATUL ULAMA KOTA SURABAYA
    @endif
</div>

<div class="row text-center g-4">
    <!-- Kolom Ketua (Kiri) -->
    <div class="col-6">
        <div class="d-flex align-items-center justify-content-center mt-2 mb-1" style="height: 85px;">
            @if($letter->chairman_signed_at)
                @php $chairSig = $letter->chairman_signature_url; @endphp
                @if($chairSig)
                    <img src="{{ $chairSig }}" alt="TTD Ketua" style="max-height: 105px; max-width: 220px; object-fit: contain;">
                @else
                    <div class="p-2 border rounded-3 bg-success-subtle text-success small fw-semibold text-center" style="width: 140px; height: 85px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <i class="bi bi-patch-check-fill fs-3 mb-1"></i>
                        <span>Sah & Ditandatangani</span>
                    </div>
                @endif
            @else
                <div class="p-3 border rounded-3 bg-light text-muted small fst-italic" style="width: 140px; height: 85px; display: flex; align-items: center; justify-content: center;">
                    Belum TTD Ketua
                </div>
            @endif
        </div>
        <div class="fw-bold text-decoration-underline mt-1">{{ $letter->chairman_name ?? '....................................' }}</div>
        <div class="small text-dark fw-semibold">{{ $letter->chairman_position ?? 'Ketua' }}</div>
    </div>

    <!-- Kolom Sekretaris (Kanan) -->
    <div class="col-6">
        <div class="d-flex align-items-center justify-content-center mt-2 mb-1 position-relative" style="height: 85px;">
            @if($letter->secretary_signed_at)
                @php 
                    $secSig = $letter->secretary_signature_url;
                    $stampUrl = $letter->stamp_url;
                @endphp
                @if($secSig)
                    <img src="{{ $secSig }}" alt="TTD Sekretaris" style="max-height: 105px; max-width: 220px; object-fit: contain; position: relative; z-index: 1;">
                @else
                    <div class="p-2 border rounded-3 bg-success-subtle text-success small fw-semibold text-center" style="width: 140px; height: 85px; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; z-index: 1;">
                        <i class="bi bi-patch-check-fill fs-3 mb-1"></i>
                        <span>Sah & Ditandatangani</span>
                    </div>
                @endif

                <!-- Gambar Stempel diletakkan di atas TTD Sekretaris -->
                @if($stampUrl)
                    <img src="{{ $stampUrl }}" alt="Stempel Resmi" 
                         style="position: absolute; width: 115px; height: 115px; object-fit: contain; pointer-events: none; z-index: 2; opacity: 0.88; transform: translate(-25%, -8%) rotate(-8deg);">
                @endif
            @else
                <div class="p-3 border rounded-3 bg-light text-muted small fst-italic" style="width: 140px; height: 85px; display: flex; align-items: center; justify-content: center;">
                    Belum TTD Sekretaris
                </div>
            @endif
        </div>
        <div class="fw-bold text-decoration-underline mt-1">{{ $letter->secretary_name ?? '....................................' }}</div>
        <div class="small text-dark fw-semibold">{{ $letter->secretary_position ?? 'Sekretaris' }}</div>
    </div>
</div>

<!-- Verifikasi Keamanan Dokumen Resmi SIKAP-ISNU -->
<div class="d-flex align-items-center justify-content-center gap-3 mt-4 pt-3 border-top border-dashed">
    <div class="flex-shrink-0 bg-white p-1 border rounded-2 shadow-sm d-flex align-items-center justify-content-center">
        @php $verifyQr = $letter->verification_qr_data_url; @endphp
        @if($verifyQr)
            <img src="{{ $verifyQr }}" alt="QR Verifikasi Dokumen" style="width: 58px; height: 58px; object-fit: contain;">
        @else
            <i class="bi bi-qr-code text-muted" style="font-size: 2.5rem;"></i>
        @endif
    </div>
    <div class="text-muted text-start" style="font-size: 0.78rem; line-height: 1.45; max-width: 560px;">
        Dokumen ini diterbitkan secara resmi melalui SIKAP-ISNU. Scan QRCode ini untuk verifikasi otentisitas dokumen. Kode Surat: {{ $letter->letter_code }}.
    </div>
</div>

<!-- Footer Banner Resmi ISNU -->
<div class="mt-3 d-flex align-items-center overflow-hidden rounded-3 shadow-none" style="height: 38px;">
    <div class="flex-shrink-0" style="width: 14.8%; height: 100%; background-color: #00af50;"></div>
    <div class="flex-grow-1 d-flex align-items-center px-3 text-white small fw-medium" style="height: 100%; background-color: #4f81bc; font-size: 0.8rem; font-family: 'Trebuchet MS', Arial, sans-serif;">
        Dari Kontemplasi Menjadi Aksi [] Menyapa Semua [] Merangkul Umat [] Menanam untuk Bangsa
    </div>
</div>
@endif

@php
    $previewHtmlAttachments = $letter->relationLoaded('htmlAttachments')
        ? $letter->htmlAttachments
        : ($letter->exists ? $letter->htmlAttachments()->get() : collect());
@endphp
@if($previewHtmlAttachments->isNotEmpty())
    <div class="mt-4 pt-3 border-top">
        @foreach($previewHtmlAttachments as $attIndex => $htmlAtt)
            <div class="border rounded-4 p-3 p-md-4 bg-white shadow-sm {{ !$loop->last ? 'mb-3' : '' }}">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-2 mb-3">
                    <div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 small">
                            <i class="bi bi-file-earmark-richtext me-1"></i>
                            Lampiran{{ $previewHtmlAttachments->count() > 1 ? ' ' . ($attIndex + 1) : '' }} (Teks HTML)
                        </span>
                        @if(!empty($htmlAtt->title))
                            <h6 class="fw-bold text-dark mt-2 mb-0 text-uppercase">{{ $htmlAtt->title }}</h6>
                        @endif
                    </div>
                    <div class="small text-muted text-md-end">
                        <div><strong>Nomor:</strong> {{ $letter->formatted_letter_number }}</div>
                        <div><strong>Tanggal:</strong> {{ $letter->formatted_date_letter }}</div>
                    </div>
                </div>
                <div class="letter-preview-body text-justify" style="line-height: 1.7;">
                    @if(str_contains((string) $htmlAtt->content, '<') && str_contains((string) $htmlAtt->content, '>'))
                        {!! $htmlAtt->content !!}
                    @else
                        {!! nl2br(e((string) $htmlAtt->content)) !!}
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
