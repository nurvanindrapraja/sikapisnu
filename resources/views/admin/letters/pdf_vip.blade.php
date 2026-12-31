@php
    $secSigBase64 = $secSigBase64 ?? null;
    $chairSigBase64 = $chairSigBase64 ?? null;
    $stampBase64 = $stampBase64 ?? null;
    $verificationQrBase64 = $verificationQrBase64 ?? null;
    $vipLogoBase64 = $vipLogoBase64 ?? null;
    $vipLogoExt = $vipLogoExt ?? 'png';
    $vipBackgroundDataUri = $vipBackgroundDataUri ?? app(\App\Services\LetterService::class)->buildVipBackgroundDataUri();
    $logoDataUri = $vipLogoBase64 ? "data:image/{$vipLogoExt};base64,{$vipLogoBase64}" : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Undangan VIP - {{ $letter->formatted_letter_number }}</title>
    <style>
        @page {
            size: a5 landscape;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            background-color: #fdfbf5;
            font-family: 'Times New Roman', Times, serif;
            font-size: 9pt;
            line-height: 1.28;
            color: #1b2a22;
        }

        /* Bingkai luar hijau zamrud ISNU (presisi penuh di A5 landscape 210x148mm) */
        .outer-frame {
            position: fixed;
            top: 4mm;
            right: 4mm;
            bottom: 4mm;
            left: 4mm;
            border: 2.5pt solid #005b30;
            background-color: #fdfbf5;
            z-index: 1;
        }
        /* Background ornamen hijau-emas di dalam bingkai */
        .inner-bg {
            position: fixed;
            top: 6.2mm;
            left: 6.2mm;
            width: 197.6mm;
            height: 135.6mm;
            z-index: 2;
        }
        /* Watermark halus logo ISNU di tengah */
        .watermark-logo {
            position: fixed;
            top: 50mm;
            left: 81mm;
            width: 48mm;
            height: 48mm;
            opacity: 0.055;
            z-index: 3;
        }
        /* Bingkai dalam emas */
        .inner-frame {
            position: fixed;
            top: 6.3mm;
            right: 6.3mm;
            bottom: 6.3mm;
            left: 6.3mm;
            border: 1pt solid #c59b38;
            z-index: 4;
        }
        /* Aksen siku sudut hijau */
        .corner {
            position: fixed;
            width: 7.5mm;
            height: 7.5mm;
            z-index: 5;
        }
        .corner-tl {
            top: 6mm;
            left: 6mm;
            border-top: 2.5pt solid #005b30;
            border-left: 2.5pt solid #005b30;
        }
        .corner-tr {
            top: 6mm;
            right: 6mm;
            border-top: 2.5pt solid #005b30;
            border-right: 2.5pt solid #005b30;
        }
        .corner-bl {
            bottom: 6mm;
            left: 6mm;
            border-bottom: 2.5pt solid #005b30;
            border-left: 2.5pt solid #005b30;
        }
        .corner-br {
            bottom: 6mm;
            right: 6mm;
            border-bottom: 2.5pt solid #005b30;
            border-right: 2.5pt solid #005b30;
        }

        /* Area konten utama */
        .content-wrap {
            position: relative;
            z-index: 10;
            padding: 5.8mm 15mm 5mm 15mm;
        }

        /* Header dengan Logo ISNU diperbesar di tengah atas */
        .vip-header {
            text-align: center;
            margin-bottom: 1.3mm;
        }
        .vip-logo {
            height: 15.8mm;
            width: auto;
            display: inline-block;
            margin-bottom: 0.5mm;
        }
        .vip-org-level {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 6.5pt;
            font-weight: bold;
            letter-spacing: 2px;
            color: #9e7724;
            text-transform: uppercase;
            line-height: 1.1;
        }
        .vip-org-name {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.6pt;
            font-weight: bold;
            color: #004d28;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            line-height: 1.12;
            margin-top: 0.2mm;
        }
        .vip-org-address {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 6.2pt;
            color: #4b5c52;
            margin-top: 0.3mm;
        }
        .gold-divider-table {
            width: 72%;
            margin: 1mm auto 0 auto;
            border-collapse: collapse;
        }
        .gold-divider-table td {
            vertical-align: middle;
            padding: 0;
        }
        .gold-divider-line {
            border-top: 1pt solid #c59b38;
            height: 1px;
        }
        .gold-divider-center {
            width: 12px;
            text-align: center;
            color: #c59b38;
            font-size: 8pt;
            line-height: 1;
            padding: 0 3px;
        }

        /* Baris Meta Nomor, Label Undangan VIP, Tanggal */
        .vip-meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1.4mm;
        }
        .vip-meta-table td {
            vertical-align: middle;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7.4pt;
            color: #374151;
            padding: 0;
        }
        .vip-pill {
            display: inline-block;
            background-color: #005b30;
            color: #f8e3a3;
            border: 0.8pt solid #c59b38;
            padding: 1.2pt 10pt;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 8pt;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            border-radius: 10pt;
        }
        .vip-perihal {
            text-align: center;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7.8pt;
            font-weight: bold;
            color: #143323;
            margin-top: 0.8mm;
        }

        /* Penerima Tamu VIP */
        .vip-recipient-box {
            border-left: 2.2pt solid #c59b38;
            padding: 0.6mm 0 0.6mm 2.8mm;
            margin-bottom: 1.4mm;
            background-color: #f7f3e6;
            line-height: 1.22;
            font-size: 8.5pt;
        }
        .vip-recipient-label {
            font-size: 7.8pt;
            color: #4b5563;
        }
        .vip-recipient-name {
            font-weight: bold;
            color: #004d28;
            font-size: 9pt;
        }

        /* Salam & Isi Undangan */
        .vip-salutation {
            font-style: italic;
            font-weight: bold;
            font-size: 8.6pt;
            color: #005b30;
            margin-bottom: 1mm;
        }
        .body-content {
            text-align: justify;
            line-height: 1.24;
            font-size: 8.6pt;
            color: #1f2937;
            margin-bottom: 1.2mm;
        }
        .body-content p {
            margin: 0 0 1.1mm 0;
        }
        .body-content ul,
        .body-content ol {
            margin: 0.6mm 0 1.2mm 5mm;
            padding: 0;
        }
        .body-content table {
            width: 100%;
            border-collapse: collapse;
            margin: 0.8mm 0 1.1mm 0;
            font-size: 8.4pt;
        }
        .body-content table.table-bordered,
        .body-content table[border="1"] {
            border: 0.8pt solid #475569;
        }
        .body-content table.table-bordered th,
        .body-content table.table-bordered td,
        .body-content table[border="1"] th,
        .body-content table[border="1"] td {
            border: 0.8pt solid #475569;
            padding: 1.8pt 4pt;
            vertical-align: top;
        }
        .body-content table.table-bordered th,
        .body-content table[border="1"] th {
            background-color: #eef5f0;
            color: #004d28;
            font-weight: bold;
        }
        .body-content table.table-borderless,
        .body-content table[border="0"],
        .body-content table:not(.table-bordered):not([border="1"]) {
            border: none;
            width: auto;
            margin-left: 3mm;
        }
        .body-content table.table-borderless th,
        .body-content table.table-borderless td,
        .body-content table[border="0"] th,
        .body-content table[border="0"] td,
        .body-content table:not(.table-bordered):not([border="1"]) th,
        .body-content table:not(.table-bordered):not([border="1"]) td {
            border: none;
            padding: 0.6pt 2.5pt;
            vertical-align: top;
        }
        .body-content table.table-borderless td:first-child,
        .body-content table[border="0"] td:first-child {
            width: 28mm;
            font-weight: bold;
            color: #143323;
            white-space: nowrap;
        }
        .body-content table.table-borderless td:nth-child(2),
        .body-content table[border="0"] td:nth-child(2) {
            width: 4mm;
            text-align: center;
        }
        .vip-closing {
            font-style: italic;
            font-weight: bold;
            font-size: 8.4pt;
            color: #005b30;
            margin-bottom: 1.4mm;
            page-break-inside: avoid;
        }

        /* Blok Tanda Tangan 2 Kolom */
        .signature-section {
            page-break-inside: avoid;
        }
        .signature-org-header {
            text-align: center;
            font-family: Helvetica, Arial, sans-serif;
            font-weight: bold;
            font-size: 7.2pt;
            letter-spacing: 0.4px;
            color: #004d28;
            margin-bottom: 0.2mm;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 5mm;
        }
        .sig-box {
            height: 9.5mm;
            margin: 0 auto;
            position: relative;
            text-align: center;
        }
        .sig-box img.sig-img {
            position: relative;
            z-index: 2;
            max-height: 12mm;
            max-width: 34mm;
            display: inline-block;
            vertical-align: bottom;
            margin-bottom: -1.5mm;
        }
        .sig-box img.stamp-img {
            position: absolute;
            z-index: 1;
            top: -2.2mm;
            left: 50%;
            margin-left: -15.5mm;
            width: 15mm;
            height: 15mm;
            opacity: 0.85;
        }
        .signer-name {
            font-family: Helvetica, Arial, sans-serif;
            font-weight: bold;
            text-decoration: underline;
            font-size: 7.8pt;
            color: #111827;
            margin-top: 0.2mm;
        }
        .signer-position {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7pt;
            color: #374151;
            margin-top: 0.1mm;
        }
        .waiting-sign {
            color: #8a948e;
            font-style: italic;
            font-size: 7pt;
            height: 9.5mm;
            line-height: 9.5mm;
        }

        /* QR Verifikasi rapi & besar agar mudah discan */
        .verification-table {
            width: 78%;
            margin: 1.2mm auto 0 auto;
            border-top: 0.6pt dashed #c59b38;
            padding-top: 1.2mm;
            page-break-inside: avoid;
        }
        .html-attachment-page {
            page-break-before: always;
            position: relative;
            z-index: 10;
            padding: 10mm 15mm 9mm 15mm;
        }
        .attachment-title {
            text-align: center;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #004d28;
            margin-bottom: 4mm;
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>
    <!-- Lapisan Bingkai & Ornamen A5 Landscape -->
    <div class="outer-frame"></div>
    @if(! empty($vipBackgroundDataUri))
        <img src="{{ $vipBackgroundDataUri }}" class="inner-bg" alt="">
    @endif
    @if($logoDataUri)
        <img src="{{ $logoDataUri }}" class="watermark-logo" alt="">
    @endif
    <div class="inner-frame"></div>
    <div class="corner corner-tl"></div>
    <div class="corner corner-tr"></div>
    <div class="corner corner-bl"></div>
    <div class="corner corner-br"></div>

    <div class="content-wrap">
        <!-- LOGO ISNU DIPERBESAR DI TENGAH ATAS -->
        <div class="vip-header">
            @if($logoDataUri)
                <img src="{{ $logoDataUri }}" class="vip-logo" alt="Logo ISNU">
            @elseif(file_exists(public_path('images/logo_isnu.png')))
                <img src="{{ public_path('images/logo_isnu.png') }}" class="vip-logo" alt="Logo ISNU">
            @else
                <img src="{{ public_path('images/kop_logo_isnu.jpeg') }}" class="vip-logo" alt="Logo ISNU">
            @endif

            @if($letter->isLevelPac())
                <div class="vip-org-level">PIMPINAN ANAK CABANG</div>
                <div class="vip-org-name">
                    IKATAN SARJANA NAHDLATUL ULAMA KECAMATAN {{ strtoupper($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? 'SURABAYA')) }}
                </div>
            @else
                <div class="vip-org-level">PIMPINAN CABANG</div>
                <div class="vip-org-name">IKATAN SARJANA NAHDLATUL ULAMA KOTA SURABAYA</div>
            @endif
            <div class="vip-org-address">
                Jalan Bubutan VI/2 Surabaya &bull; www.isnusurabaya.or.id &bull; isnukotasurabaya@gmail.com
            </div>

            <table class="gold-divider-table">
                <tr>
                    <td><div class="gold-divider-line"></div></td>
                    <td class="gold-divider-center">&bull;</td>
                    <td><div class="gold-divider-line"></div></td>
                </tr>
            </table>
        </div>

        <!-- NOMOR, BADGE UNDANGAN VIP, TANGGAL & PERIHAL -->
        <table class="vip-meta-table">
            <tr>
                <td style="width: 34%; text-align: left;">
                    No: <strong style="color: #111827;">{{ $letter->formatted_letter_number }}</strong>
                </td>
                <td style="width: 32%; text-align: center;">
                    <span class="vip-pill">UNDANGAN VIP</span>
                </td>
                <td style="width: 34%; text-align: right;">
                    {{ $letter->kota_asal ?? 'Surabaya' }}, {{ $letter->formatted_date_letter }}
                </td>
            </tr>
            @if(! empty($letter->perihal))
                <tr>
                    <td colspan="3">
                        <div class="vip-perihal">{{ $letter->perihal }}</div>
                    </td>
                </tr>
            @endif
        </table>

        <!-- PENERIMA TAMU VIP -->
        <div class="vip-recipient-box">
            <span class="vip-recipient-label">Kepada Yang Terhormat,</span>
            <span class="vip-recipient-name">{{ $letter->tujuan_surat }}</span><br>
            <span class="vip-recipient-label">di</span> <u style="font-weight: bold; color: #1b2a22;">{{ $letter->kota_tujuan ?? 'Surabaya' }}</u>
        </div>

        <!-- SALAM PEMBUKA -->
        <div class="vip-salutation">
            Assalamu'alaikum Warahmatullahi Wabarakatuh
        </div>

        <!-- ISI UNDANGAN -->
        <div class="body-content">
            @if(str_contains((string) $letter->isi_surat, '<') && str_contains((string) $letter->isi_surat, '>'))
                {!! $letter->isi_surat !!}
            @else
                {!! nl2br(e((string) $letter->isi_surat)) !!}
            @endif
        </div>

        <!-- SALAM PENUTUP -->
        <div class="vip-closing">
            Wallahul Muwaffiq Ila Aqwamith Thariq &mdash; Wassalamu'alaikum Warahmatullahi Wabarakatuh
        </div>

        <!-- TANDA TANGAN DIGITAL 2 KOLOM -->
        <div class="signature-section">
            <div class="signature-org-header">
                @if($letter->isLevelPac())
                    PIMPINAN ANAK CABANG IKATAN SARJANA NAHDLATUL ULAMA KECAMATAN {{ strtoupper($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? 'SURABAYA')) }}
                @else
                    PIMPINAN CABANG IKATAN SARJANA NAHDLATUL ULAMA KOTA SURABAYA
                @endif
            </div>

            <table class="signature-table">
                <tr>
                    <td>
                        <div class="sig-box">
                            @if($chairSigBase64)
                                <img src="data:image/png;base64,{{ $chairSigBase64 }}" class="sig-img" alt="TTD Ketua">
                            @elseif($letter->chairman_signed_at)
                                <div class="waiting-sign">(Telah Ditandatangani Digital)</div>
                            @else
                                <div class="waiting-sign">(Menunggu TTD Digital Ketua)</div>
                            @endif
                        </div>
                        <div class="signer-name">{{ $letter->chairman_name ?? '....................................' }}</div>
                        <div class="signer-position">{{ $letter->chairman_position ?? 'Ketua' }}</div>
                    </td>
                    <td>
                        <div class="sig-box">
                            @if($secSigBase64)
                                <img src="data:image/png;base64,{{ $secSigBase64 }}" class="sig-img" alt="TTD Sekretaris">
                            @elseif($letter->secretary_signed_at)
                                <div class="waiting-sign">(Telah Ditandatangani Digital)</div>
                            @else
                                <div class="waiting-sign">(Menunggu TTD Digital Sekretaris)</div>
                            @endif

                            @if($letter->secretary_signed_at && $stampBase64)
                                <img src="data:image/png;base64,{{ $stampBase64 }}" class="stamp-img" alt="Stempel Resmi">
                            @endif
                        </div>
                        <div class="signer-name">{{ $letter->secretary_name ?? '....................................' }}</div>
                        <div class="signer-position">{{ $letter->secretary_position ?? 'Sekretaris' }}</div>
                    </td>
                </tr>
            </table>

            <!-- FOOTER QR VERIFIKASI -->
            <table class="verification-table">
                <tr>
                    <td style="width: 48px; vertical-align: middle; text-align: center;">
                        @if($verificationQrBase64)
                            <img src="data:image/png;base64,{{ $verificationQrBase64 }}" alt="QR Verifikasi" style="width: 42px; height: 42px; border: 0.6pt solid #cbd5e1; padding: 1.5px; background: #fff;">
                        @endif
                    </td>
                    <td style="vertical-align: middle; padding-left: 7px; font-family: Helvetica, Arial, sans-serif; font-size: 6.4pt; color: #52635a; text-align: left; line-height: 1.3;">
                        <strong>Verifikasi Keaslian Dokumen</strong><br>
                        Undangan resmi diterbitkan melalui SIKAP-ISNU. Pindai QRCode ini untuk verifikasi keaslian dokumen. Kode Surat: {{ $letter->letter_code }}.
                    </td>
                </tr>
            </table>
        </div>
    </div>

    @php
        $htmlAttachments = $letter->relationLoaded('htmlAttachments')
            ? $letter->htmlAttachments
            : ($letter->exists ? $letter->htmlAttachments()->get() : collect());
    @endphp
    @foreach($htmlAttachments as $attIndex => $htmlAtt)
        <div class="html-attachment-page">
            <div class="vip-header" style="margin-bottom: 3mm;">
                @if($logoDataUri)
                    <img src="{{ $logoDataUri }}" style="height: 10mm; width: auto;" alt="Logo ISNU">
                @endif
                <div class="vip-org-address">
                    Lampiran{{ $htmlAttachments->count() > 1 ? ' ' . ($attIndex + 1) : '' }} Undangan VIP &bull; Nomor: {{ $letter->formatted_letter_number }} &bull; {{ $letter->formatted_date_letter }}
                </div>
            </div>

            @if(! empty($htmlAtt->title))
                <div class="attachment-title">{{ $htmlAtt->title }}</div>
            @endif

            <div class="body-content">
                @if(str_contains((string) $htmlAtt->content, '<') && str_contains((string) $htmlAtt->content, '>'))
                    {!! $htmlAtt->content !!}
                @else
                    {!! nl2br(e((string) $htmlAtt->content)) !!}
                @endif
            </div>
        </div>
    @endforeach
</body>
</html>
