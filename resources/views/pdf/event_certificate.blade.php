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
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 297mm;
            height: 210mm;
            background-color: #fffef9;
            font-family: "DejaVu Serif", Georgia, serif;
            color: #1a2e22;
        }
        .page-wrap {
            position: relative;
            width: 297mm;
            height: 210mm;
            padding: 9mm;
            overflow: hidden;
        }
        /* Bingkai luar hijau ISNU */
        .outer-frame {
            width: 100%;
            height: 100%;
            border: 4pt solid #006837;
            padding: 4pt;
            position: relative;
            background-color: #fffef9;
        }
        /* Bingkai dalam emas */
        .inner-frame {
            width: 100%;
            height: 100%;
            border: 1.8pt solid #c5a059;
            padding: 8mm 14mm 7mm 14mm;
            position: relative;
            text-align: center;
        }
        /* Aksen sudut hijau-emas */
        .corner {
            position: absolute;
            width: 16mm;
            height: 16mm;
        }
        .corner-tl {
            top: -1pt;
            left: -1pt;
            border-top: 5pt solid #006837;
            border-left: 5pt solid #006837;
        }
        .corner-tr {
            top: -1pt;
            right: -1pt;
            border-top: 5pt solid #006837;
            border-right: 5pt solid #006837;
        }
        .corner-bl {
            bottom: -1pt;
            left: -1pt;
            border-bottom: 5pt solid #006837;
            border-left: 5pt solid #006837;
        }
        .corner-br {
            bottom: -1pt;
            right: -1pt;
            border-bottom: 5pt solid #006837;
            border-right: 5pt solid #006837;
        }

        /* Header Organisasi */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3mm;
        }
        .logo-img {
            height: 18mm;
            width: auto;
        }
        .org-line1 {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 2px;
            color: #006837;
            margin: 1.5mm 0 0 0;
        }
        .org-line2 {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11.5pt;
            font-weight: bold;
            letter-spacing: 1px;
            color: #0b4628;
            margin: 0.5mm 0 0 0;
        }
        .org-line3 {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 1.5px;
            color: #8a6d29;
            margin: 0.5mm 0 0 0;
        }

        /* Judul Sertifikat */
        .cert-title {
            font-size: 27pt;
            font-weight: bold;
            letter-spacing: 6px;
            color: #006837;
            margin: 2.5mm 0 1mm 0;
            line-height: 1;
        }
        .gold-divider {
            width: 68mm;
            height: 1.5pt;
            background-color: #c5a059;
            margin: 1.5mm auto 2mm auto;
        }
        .cert-number {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            color: #495057;
            letter-spacing: 0.8px;
            margin: 0 0 4.5mm 0;
        }
        .cert-number strong {
            color: #1f2937;
        }

        /* Isi Penerima */
        .given-to {
            font-size: 10.5pt;
            font-style: italic;
            color: #4b5563;
            margin: 0 0 2mm 0;
        }
        .recipient-name {
            font-size: 22pt;
            font-weight: bold;
            color: #0b3d22;
            margin: 0 auto 1.5mm auto;
            padding: 0 10mm 1.5mm 10mm;
            display: inline-block;
            border-bottom: 1.5pt solid #c5a059;
            line-height: 1.15;
        }
        .recipient-inst {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            color: #4b5563;
            margin: 1mm 0 3.5mm 0;
        }
        .statement {
            font-size: 10.5pt;
            color: #374151;
            line-height: 1.5;
            margin: 0 auto 1.5mm auto;
            width: 88%;
        }
        .event-title {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 13.5pt;
            font-weight: bold;
            color: #006837;
            line-height: 1.3;
            margin: 1mm auto 2mm auto;
            width: 90%;
        }
        .event-meta {
            font-size: 10pt;
            color: #374151;
            line-height: 1.45;
            margin: 0 auto 3.5mm auto;
            width: 88%;
        }

        /* Tanggal & Tanda Tangan */
        .issue-date {
            font-size: 9.5pt;
            color: #1f2937;
            margin: 0 0 2mm 0;
        }
        .sig-table {
            width: 86%;
            margin: 0 auto;
            border-collapse: collapse;
        }
        .sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 6mm;
        }
        .signer-role {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 1mm;
        }
        .sig-box {
            height: 22mm;
            position: relative;
            text-align: center;
            margin: 0 auto;
        }
        .sig-box img.sig-img {
            max-height: 21mm;
            max-width: 56mm;
            display: inline-block;
            vertical-align: middle;
        }
        /* Stempel dibubuhkan pada tanda tangan Sekretaris */
        .sig-box img.stamp-img {
            position: absolute;
            top: -4mm;
            left: 20mm;
            width: 27mm;
            height: 27mm;
            opacity: 0.85;
        }
        .signer-name {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10pt;
            font-weight: bold;
            text-decoration: underline;
            color: #111827;
            margin-top: 1mm;
        }

        /* QR Verifikasi di pojok kiri bawah */
        .qr-corner {
            position: absolute;
            left: 8mm;
            bottom: 6mm;
            text-align: left;
            width: 44mm;
        }
        .qr-corner img {
            width: 15mm;
            height: 15mm;
            border: 0.8pt solid #d1d5db;
            padding: 1pt;
            background: #ffffff;
        }
        .qr-caption {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 6.2pt;
            color: #6b7280;
            line-height: 1.25;
            margin-top: 0.8mm;
        }
    </style>
</head>
<body>
<div class="page-wrap">
    <div class="outer-frame">
        <div class="inner-frame">
            <div class="corner corner-tl"></div>
            <div class="corner corner-tr"></div>
            <div class="corner corner-bl"></div>
            <div class="corner corner-br"></div>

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
                pada tanggal <strong>{{ $formattedEventDate }}</strong>
                @if($event->location)
                    bertempat di <strong>{{ $event->location }}</strong>
                @endif
                .
            </div>

            <!-- Tanggal Terbit & Tanda Tangan Penyelenggara -->
            <div class="issue-date">Surabaya, {{ $formattedEventDate }}</div>

            <table class="sig-table">
                <tr>
                    <!-- Kiri: Ketua Penyelenggara -->
                    <td>
                        <div class="signer-role">{{ $chairman_label }}</div>
                        <div class="sig-box">
                            @if($chairman_signature_data_uri)
                                <img src="{{ $chairman_signature_data_uri }}" class="sig-img" alt="TTD Ketua">
                            @endif
                        </div>
                        <div class="signer-name">{{ $chairman_name }}</div>
                    </td>

                    <!-- Kanan: Sekretaris Penyelenggara + Stempel -->
                    <td>
                        <div class="signer-role">{{ $secretary_label }}</div>
                        <div class="sig-box">
                            @if($secretary_signature_data_uri)
                                <img src="{{ $secretary_signature_data_uri }}" class="sig-img" alt="TTD Sekretaris">
                            @endif
                            @if($stamp_data_uri)
                                <img src="{{ $stamp_data_uri }}" class="stamp-img" alt="Stempel Resmi">
                            @endif
                        </div>
                        <div class="signer-name">{{ $secretary_name }}</div>
                    </td>
                </tr>
            </table>

            <!-- QR Verifikasi Keaslian Sertifikat -->
            @if($qrDataUri)
                <div class="qr-corner">
                    <img src="{{ $qrDataUri }}" alt="QR Verifikasi">
                    <div class="qr-caption">
                        Scan QR untuk verifikasi keaslian sertifikat SIKAP ISNU
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
</body>
</html>
