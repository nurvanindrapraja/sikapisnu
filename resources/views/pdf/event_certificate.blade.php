<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sertifikat - {{ $presence->name }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        html, body {
            margin: 0;
            padding: 0;
            background-color: #fffef9;
            font-family: "DejaVu Serif", Georgia, serif;
            color: #1a2e22;
        }
        /* Bingkai luar hijau ISNU (fixed agar presisi di semua 4 sisi A4 landscape DomPDF) */
        .outer-frame {
            position: fixed;
            top: 8mm;
            right: 8mm;
            bottom: 8mm;
            left: 8mm;
            border: 3.5pt solid #006837;
            background-color: #fffef9;
            z-index: 1;
        }
        /* Background ornamen di dalam bingkai sertifikat */
        .inner-bg {
            position: fixed;
            top: 11.2mm;
            left: 11.2mm;
            width: 274.6mm;
            height: 187.6mm;
            z-index: 2;
        }
        /* Watermark halus logo ISNU di tengah bingkai */
        .watermark-logo {
            position: fixed;
            top: 66mm;
            left: 109.5mm;
            width: 78mm;
            height: 78mm;
            opacity: 0.065;
            z-index: 3;
        }
        /* Bingkai dalam emas */
        .inner-frame {
            position: fixed;
            top: 11mm;
            right: 11mm;
            bottom: 11mm;
            left: 11mm;
            border: 1.5pt solid #c5a059;
            z-index: 4;
        }
        /* Aksen sudut hijau */
        .corner {
            position: fixed;
            width: 14mm;
            height: 14mm;
            z-index: 5;
        }
        .corner-tl {
            top: 10.6mm;
            left: 10.6mm;
            border-top: 4.5pt solid #006837;
            border-left: 4.5pt solid #006837;
        }
        .corner-tr {
            top: 10.6mm;
            right: 10.6mm;
            border-top: 4.5pt solid #006837;
            border-right: 4.5pt solid #006837;
        }
        .corner-bl {
            bottom: 10.6mm;
            left: 10.6mm;
            border-bottom: 4.5pt solid #006837;
            border-left: 4.5pt solid #006837;
        }
        .corner-br {
            bottom: 10.6mm;
            right: 10.6mm;
            border-bottom: 4.5pt solid #006837;
            border-right: 4.5pt solid #006837;
        }
        /* Area isi sertifikat */
        .content-wrap {
            position: relative;
            z-index: 10;
            padding: 15.5mm 24mm 14mm 24mm;
            text-align: center;
        }

        /* Header Organisasi */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2.5mm;
        }
        .logo-img {
            height: 16.5mm;
            width: auto;
        }
        .org-line1 {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 2px;
            color: #006837;
            margin: 1.2mm 0 0 0;
        }
        .org-line2 {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 1px;
            color: #0b4628;
            margin: 0.4mm 0 0 0;
        }
        .org-line3 {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 1.5px;
            color: #8a6d29;
            margin: 0.4mm 0 0 0;
        }

        /* Judul Sertifikat */
        .cert-title {
            font-size: 26pt;
            font-weight: bold;
            letter-spacing: 6px;
            color: #006837;
            margin: 2mm 0 1mm 0;
            line-height: 1;
        }
        .gold-divider {
            width: 66mm;
            height: 1.5pt;
            background-color: #c5a059;
            margin: 1.2mm auto 1.8mm auto;
        }
        .cert-number {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            color: #495057;
            letter-spacing: 0.6px;
            margin: 0 0 4mm 0;
        }
        .cert-number strong {
            color: #1f2937;
        }

        /* Isi Penerima */
        .given-to {
            font-size: 10pt;
            font-style: italic;
            color: #4b5563;
            margin: 0 0 1.5mm 0;
        }
        .recipient-name {
            font-size: 21pt;
            font-weight: bold;
            color: #0b3d22;
            margin: 0 auto 1.2mm auto;
            padding: 0 10mm 1.5mm 10mm;
            display: inline-block;
            border-bottom: 1.5pt solid #c5a059;
            line-height: 1.15;
        }
        .recipient-inst {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            color: #4b5563;
            margin: 0.8mm 0 3mm 0;
        }
        .statement {
            font-size: 10pt;
            color: #374151;
            line-height: 1.45;
            margin: 0 auto 1.2mm auto;
            width: 90%;
        }
        .event-title {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 13pt;
            font-weight: bold;
            color: #006837;
            line-height: 1.3;
            margin: 0.8mm auto 1.8mm auto;
            width: 92%;
        }
        .event-meta {
            font-size: 9.8pt;
            color: #374151;
            line-height: 1.45;
            margin: 0 auto 3.5mm auto;
            width: 90%;
        }

        /* Tanggal & Tanda Tangan */
        .issue-date {
            font-size: 9.2pt;
            color: #1f2937;
            margin: 0 0 0.6mm 0;
        }
        .sig-org-title {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.2pt;
            font-weight: bold;
            color: #0b4628;
            margin: 0 0 1.2mm 0;
        }
        .sig-table {
            width: 84%;
            margin: 0 auto;
            border-collapse: collapse;
        }
        .sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 5mm;
        }
        .sig-box {
            height: 24mm;
            position: relative;
            text-align: center;
            margin: 0 auto;
        }
        .sig-align-table {
            width: 100%;
            height: 24mm;
            border-collapse: collapse;
        }
        .sig-align-table td {
            height: 24mm;
            width: 100%;
            padding: 0 !important;
            text-align: center;
            vertical-align: bottom !important;
        }
        .sig-box img.sig-img {
            position: relative;
            z-index: 2;
            top: 3mm;
            max-height: 22mm;
            max-width: 54mm;
            display: inline-block;
            vertical-align: bottom;
            margin-bottom: -2mm;
        }
        /* Stempel dibubuhkan pada tanda tangan Sekretaris */
        .sig-box img.stamp-img {
            position: absolute;
            z-index: 1;
            top: 1.5mm;
            left: 50%;
            margin-left: -26mm;
            width: 26mm;
            height: 26mm;
            opacity: 0.85;
        }
        .signer-name {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            text-decoration: underline;
            color: #111827;
            margin-top: 0;
        }
        .signer-role {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            font-weight: normal;
            color: #374151;
            margin-top: 0.8mm;
        }

        /* QR Verifikasi di pojok kiri bawah */
        .qr-corner {
            position: fixed;
            left: 16.5mm;
            bottom: 15.5mm;
            text-align: left;
            width: 38mm;
            z-index: 20;
        }
        .qr-corner img {
            width: 14.5mm;
            height: 14.5mm;
            border: 0.8pt solid #d1d5db;
            padding: 1pt;
            background: #ffffff;
        }
        .qr-caption {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 6pt;
            color: #6b7280;
            line-height: 1.25;
            margin-top: 0.8mm;
        }
    </style>
</head>
<body>
    <div class="outer-frame"></div>
    @if(! empty($backgroundDataUri))
        <img src="{{ $backgroundDataUri }}" class="inner-bg" alt="">
    @endif
    @if(! empty($logoDataUri))
        <img src="{{ $logoDataUri }}" class="watermark-logo" alt="">
    @endif
    <div class="inner-frame"></div>
    <div class="corner corner-tl"></div>
    <div class="corner corner-tr"></div>
    <div class="corner corner-bl"></div>
    <div class="corner corner-br"></div>

    <div class="content-wrap">
        <!-- Header Logo & Penyelenggara -->
        <table class="header-table">
            <tr>
                <td style="text-align: center;">
                    @if($logoDataUri)
                        <img src="{{ $logoDataUri }}" class="logo-img" alt="Logo ISNU">
                    @endif
                    <div class="org-line1">{{ $organizer_title_line1 }}</div>
                    <div class="org-line2">{{ $organizer_title_line2 }}</div>
                    <div class="org-line3">{{ $organizer_title_line3 }}</div>
                </td>
            </tr>
        </table>

        <!-- Judul & Nomor Sertifikat -->
        <div class="cert-title">SERTIFIKAT</div>
        <div class="gold-divider"></div>
        <div class="cert-number">Nomor: <strong>{{ $presence->certificate_number }}</strong></div>

        <!-- Penerima Sertifikat -->
        <div class="given-to">Diberikan kepada:</div>
        <div class="recipient-name">{{ $presence->name }}</div>
        <div class="recipient-inst">
            @if($presence->institution_or_pac)
                {{ $presence->institution_or_pac }}
            @else
                &nbsp;
            @endif
        </div>

        <!-- Keterangan Kegiatan & Tanggal Pelaksanaan -->
        <div class="statement">
            Atas partisipasi dan kehadirannya sebagai <strong>PESERTA</strong> dalam kegiatan:
        </div>
        <div class="event-title">{{ $event->title }}</div>
        <div class="event-meta">
            yang diselenggarakan oleh <strong>{{ $organizer_name }}</strong>
            pada tanggal <strong>{{ $formattedEventDate }}</strong>@if($event->location) bertempat di <strong>{{ trim($event->location) }}</strong>@endif.
        </div>

        <!-- Tanggal Terbit & Tanda Tangan Penyelenggara -->
        <div class="issue-date">Surabaya, {{ $formattedEventDate }}</div>
        <div class="sig-org-title">{{ $organizer_name }}</div>

        <table class="sig-table">
            <tr>
                <!-- Kiri: Ketua Penyelenggara -->
                <td>
                    <div class="sig-box">
                        <table class="sig-align-table">
                            <tr>
                                <td>
                                    @if($chairman_signature_data_uri)
                                        <img src="{{ $chairman_signature_data_uri }}" class="sig-img" alt="TTD Ketua">
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="signer-name">{{ $chairman_name }}</div>
                    <div class="signer-role">{{ $chairman_role_label ?? 'Ketua' }}</div>
                </td>

                <!-- Kanan: Sekretaris Penyelenggara + Stempel -->
                <td>
                    <div class="sig-box">
                        <table class="sig-align-table">
                            <tr>
                                <td>
                                    @if($secretary_signature_data_uri)
                                        <img src="{{ $secretary_signature_data_uri }}" class="sig-img" alt="TTD Sekretaris">
                                    @endif
                                </td>
                            </tr>
                        </table>
                        @if($stamp_data_uri)
                            <img src="{{ $stamp_data_uri }}" class="stamp-img" alt="Stempel Resmi">
                        @endif
                    </div>
                    <div class="signer-name">{{ $secretary_name }}</div>
                    <div class="signer-role">{{ $secretary_role_label ?? 'Sekretaris' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- QR Verifikasi Keaslian Sertifikat -->
    @if($qrDataUri)
        <div class="qr-corner">
            <img src="{{ $qrDataUri }}" alt="QR Verifikasi">
            <div class="qr-caption">
                Scan QR untuk verifikasi keaslian sertifikat SIKAP ISNU
            </div>
        </div>
    @endif
</body>
</html>
