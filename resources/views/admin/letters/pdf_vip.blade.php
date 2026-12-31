@php
    $secSigBase64 = $secSigBase64 ?? null;
    $chairSigBase64 = $chairSigBase64 ?? null;
    $stampBase64 = $stampBase64 ?? null;
    $verificationQrBase64 = $verificationQrBase64 ?? null;
    $vipLogoBase64 = $vipLogoBase64 ?? null;
    $vipLogoExt = $vipLogoExt ?? 'png';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Undangan VIP - {{ $letter->formatted_letter_number }}</title>
    <style>
        @page {
            size: a5 landscape;
            margin: 6mm 8mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 9pt;
            line-height: 1.32;
            color: #1a1a1a;
            margin: 0;
            padding: 0;
        }
        .vip-outer-frame {
            border: 2.2px solid #006837;
            padding: 2.5px;
            background-color: #fffef9;
        }
        .vip-inner-frame {
            border: 1px solid #c9a227;
            padding: 7px 14px 6px 14px;
            background-color: #fffef9;
        }
        .vip-header {
            text-align: center;
            margin-bottom: 5px;
            padding-bottom: 5px;
            border-bottom: 1.2px solid #c9a227;
        }
        .vip-logo {
            height: 36px;
            width: auto;
            display: inline-block;
            margin-bottom: 2px;
        }
        .vip-org-level {
            font-family: 'Trebuchet MS', Arial, sans-serif;
            font-size: 7.5pt;
            letter-spacing: 1.4px;
            color: #006837;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.15;
        }
        .vip-org-name {
            font-family: 'Trebuchet MS', Arial, sans-serif;
            font-size: 10pt;
            font-weight: bold;
            color: #004d28;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            line-height: 1.18;
        }
        .vip-org-address {
            font-family: Arial, sans-serif;
            font-size: 6.8pt;
            color: #475569;
            margin-top: 1px;
        }
        .vip-title-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
        .vip-title-bar td {
            vertical-align: middle;
            font-size: 8.5pt;
            padding: 0;
        }
        .vip-badge-title {
            font-family: 'Trebuchet MS', Arial, sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            color: #006837;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }
        .vip-recipient {
            margin-bottom: 5px;
            line-height: 1.28;
            font-size: 8.8pt;
        }
        .vip-salutation {
            font-style: italic;
            font-weight: bold;
            font-size: 8.8pt;
            color: #004d28;
            margin-bottom: 4px;
        }
        .body-content {
            text-align: justify;
            line-height: 1.32;
            font-size: 8.8pt;
            margin-bottom: 5px;
        }
        .body-content p {
            margin: 0 0 4px 0;
        }
        .body-content ul,
        .body-content ol {
            margin: 2px 0 4px 16px;
            padding: 0;
        }
        .body-content table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0;
            font-size: 8.6pt;
        }
        .body-content table.table-bordered,
        .body-content table[border="1"] {
            border: 1px solid #333333;
        }
        .body-content table.table-bordered th,
        .body-content table.table-bordered td,
        .body-content table[border="1"] th,
        .body-content table[border="1"] td {
            border: 1px solid #333333;
            padding: 2.5px 5px;
            vertical-align: top;
        }
        .body-content table.table-bordered th,
        .body-content table[border="1"] th {
            background-color: #f1f5f9;
            font-weight: bold;
        }
        .body-content table.table-borderless,
        .body-content table[border="0"],
        .body-content table:not(.table-bordered):not([border="1"]) {
            border: none;
        }
        .body-content table.table-borderless th,
        .body-content table.table-borderless td,
        .body-content table[border="0"] th,
        .body-content table[border="0"] td,
        .body-content table:not(.table-bordered):not([border="1"]) th,
        .body-content table:not(.table-bordered):not([border="1"]) td {
            border: none;
            padding: 1.5px 4px;
            vertical-align: top;
        }
        .vip-closing {
            font-style: italic;
            font-weight: bold;
            font-size: 8.6pt;
            color: #004d28;
            margin-bottom: 5px;
            page-break-inside: avoid;
        }
        .signature-section {
            page-break-inside: avoid;
        }
        .signature-org-header {
            text-align: center;
            font-weight: bold;
            font-size: 8pt;
            color: #004d28;
            margin-bottom: 2px;
            line-height: 1.2;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 6px;
        }
        .sig-box {
            height: 44px;
            margin: 0 auto;
            position: relative;
            text-align: center;
        }
        .sig-box img.sig-img {
            max-height: 52px;
            max-width: 145px;
            display: inline-block;
            vertical-align: bottom;
        }
        .sig-box img.stamp-img {
            position: absolute;
            top: -10px;
            left: 28px;
            width: 62px;
            height: 62px;
            opacity: 0.85;
        }
        .signer-name {
            font-weight: bold;
            text-decoration: underline;
            font-size: 8.5pt;
            margin-top: 1px;
        }
        .signer-position {
            font-size: 7.8pt;
            color: #111;
            margin-top: 1px;
        }
        .waiting-sign {
            color: #888;
            font-style: italic;
            font-size: 7.5pt;
            height: 44px;
            line-height: 44px;
        }
        .verification-table {
            width: 100%;
            margin-top: 5px;
            border-top: 0.8px dashed #b8b8b8;
            padding-top: 4px;
            page-break-inside: avoid;
        }
        .html-attachment-page {
            page-break-before: always;
        }
        .attachment-title {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #004d28;
            margin-bottom: 8px;
            letter-spacing: 0.4px;
        }
    </style>
</head>
<body>
    <div class="vip-outer-frame">
        <div class="vip-inner-frame">
            <!-- LOGO ISNU DI TENGAH ATAS UNDANGAN VIP -->
            <div class="vip-header">
                @if($vipLogoBase64)
                    <img src="data:image/{{ $vipLogoExt }};base64,{{ $vipLogoBase64 }}" class="vip-logo" alt="Logo ISNU">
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
                    Jalan Bubutan VI/2 Surabaya &bull; Website: www.isnusurabaya.or.id &bull; Email: isnukotasurabaya@gmail.com
                </div>
            </div>

            <!-- JUDUL UNDANGAN, NOMOR, DAN TANGGAL -->
            <table class="vip-title-bar">
                <tr>
                    <td style="width: 34%; text-align: left; color: #334155;">
                        No: <strong>{{ $letter->formatted_letter_number }}</strong>
                    </td>
                    <td style="width: 32%; text-align: center;">
                        <span class="vip-badge-title">UNDANGAN VIP</span>
                    </td>
                    <td style="width: 34%; text-align: right; color: #334155;">
                        {{ $letter->kota_asal ?? 'Surabaya' }}, {{ $letter->formatted_date_letter }}
                    </td>
                </tr>
                @if(!empty($letter->perihal))
                    <tr>
                        <td colspan="3" style="text-align: center; padding-top: 2px; font-size: 8.6pt; font-weight: bold; color: #111;">
                            Perihal: {{ $letter->perihal }}
                        </td>
                    </tr>
                @endif
            </table>

            <!-- PENERIMA / TAMU VIP -->
            <div class="vip-recipient">
                Kepada Yang Terhormat, <strong>{{ $letter->tujuan_surat }}</strong><br>
                di <u>{{ $letter->kota_tujuan ?? 'Surabaya' }}</u>
            </div>

            <!-- SALAM PEMBUKA -->
            <div class="vip-salutation">
                Assalamu'alaikum Warahmatullahi Wabarakatuh
            </div>

            <!-- ISI UNDANGAN VIP -->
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

            <!-- PENANDATANGANAN DIGITAL 2 KOLOM -->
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

                <!-- QR VERIFIKASI -->
                <table class="verification-table">
                    <tr>
                        <td style="width: 36px; vertical-align: middle; text-align: center;">
                            @if($verificationQrBase64)
                                <img src="data:image/png;base64,{{ $verificationQrBase64 }}" alt="QR Verifikasi" style="width: 32px; height: 32px;">
                            @endif
                        </td>
                        <td style="vertical-align: middle; padding-left: 6px; font-family: Arial, sans-serif; font-size: 6.8pt; color: #555; text-align: left; line-height: 1.25;">
                            Undangan resmi diterbitkan melalui SIKAP-ISNU. Pindai QRCode untuk verifikasi keaslian dokumen. Kode Surat: {{ $letter->letter_code }}.
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    @php
        $htmlAttachments = $letter->relationLoaded('htmlAttachments')
            ? $letter->htmlAttachments
            : ($letter->exists ? $letter->htmlAttachments()->get() : collect());
    @endphp
    @foreach($htmlAttachments as $attIndex => $htmlAtt)
        <div class="html-attachment-page">
            <div class="vip-outer-frame">
                <div class="vip-inner-frame">
                    <div class="vip-header" style="margin-bottom: 6px;">
                        @if($vipLogoBase64)
                            <img src="data:image/{{ $vipLogoExt }};base64,{{ $vipLogoBase64 }}" style="height: 26px; width: auto;" alt="Logo ISNU">
                        @endif
                        <div style="font-size: 7.5pt; color: #475569; font-family: Arial, sans-serif;">
                            Lampiran{{ $htmlAttachments->count() > 1 ? ' ' . ($attIndex + 1) : '' }} Undangan VIP &bull; Nomor: {{ $letter->formatted_letter_number }} &bull; {{ $letter->formatted_date_letter }}
                        </div>
                    </div>

                    @if(!empty($htmlAtt->title))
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
            </div>
        </div>
    @endforeach
</body>
</html>
