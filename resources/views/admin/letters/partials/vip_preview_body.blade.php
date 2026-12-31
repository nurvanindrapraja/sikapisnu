@php
    $vipBgUri = app(\App\Services\LetterService::class)->buildVipBackgroundDataUri();
@endphp
<style>
    .vip-a5-wrapper {
        width: 100%;
        max-width: 820px;
        margin: 0 auto;
    }
    .vip-a5-sheet {
        width: 100%;
        aspect-ratio: 210 / 148;
        container-type: inline-size;
        background-color: #fdfbf5;
        border-radius: 6px;
        box-shadow: 0 8px 28px rgba(15, 23, 42, 0.12);
        padding: 1.9cqi;
        box-sizing: border-box;
        display: flex;
    }
    .vip-a5-outer-frame {
        flex: 1 1 auto;
        width: 100%;
        border: 0.45cqi solid #005b30;
        padding: 0.85cqi;
        background-color: #fdfbf5;
        display: flex;
        box-sizing: border-box;
    }
    .vip-a5-inner-frame {
        flex: 1 1 auto;
        width: 100%;
        position: relative;
        overflow: hidden;
        border: 0.18cqi solid #c59b38;
        background-color: #fdfbf5;
        background-size: 100% 100%;
        background-repeat: no-repeat;
        padding: 2.3cqi 5.8cqi 2cqi 5.8cqi;
        font-family: 'Times New Roman', Times, serif;
        color: #1b2a22;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-sizing: border-box;
    }
    .vip-a5-corner {
        position: absolute;
        width: 3.6cqi;
        height: 3.6cqi;
        pointer-events: none;
        z-index: 3;
    }
    .vip-a5-corner-tl { top: 0; left: 0; border-top: 0.5cqi solid #005b30; border-left: 0.5cqi solid #005b30; }
    .vip-a5-corner-tr { top: 0; right: 0; border-top: 0.5cqi solid #005b30; border-right: 0.5cqi solid #005b30; }
    .vip-a5-corner-bl { bottom: 0; left: 0; border-bottom: 0.5cqi solid #005b30; border-left: 0.5cqi solid #005b30; }
    .vip-a5-corner-br { bottom: 0; right: 0; border-bottom: 0.5cqi solid #005b30; border-right: 0.5cqi solid #005b30; }
    .vip-a5-watermark {
        position: absolute;
        top: 52%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 23cqi;
        height: 23cqi;
        object-fit: contain;
        opacity: 0.055;
        pointer-events: none;
        z-index: 1;
    }
    .vip-a5-content {
        position: relative;
        z-index: 2;
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        justify-content: space-between;
    }
    .vip-a5-header {
        text-align: center;
        margin-bottom: 0.9cqi;
    }
    .vip-a5-logo {
        height: 7.4cqi;
        width: auto;
        display: inline-block;
        margin-bottom: 0.3cqi;
    }
    .vip-a5-org-level {
        font-family: 'Plus Jakarta Sans', Helvetica, Arial, sans-serif;
        font-size: 1.08cqi;
        font-weight: 700;
        letter-spacing: 0.3cqi;
        color: #9e7724;
        text-transform: uppercase;
        line-height: 1.15;
    }
    .vip-a5-org-name {
        font-family: 'Plus Jakarta Sans', Helvetica, Arial, sans-serif;
        font-size: 1.56cqi;
        font-weight: 800;
        color: #004d28;
        text-transform: uppercase;
        letter-spacing: 0.08cqi;
        line-height: 1.15;
        margin-top: 0.15cqi;
    }
    .vip-a5-org-address {
        font-family: Arial, sans-serif;
        font-size: 1.02cqi;
        color: #4b5c52;
        margin-top: 0.2cqi;
    }
    .vip-a5-divider {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.8cqi;
        width: 72%;
        margin: 0.65cqi auto 0 auto;
    }
    .vip-a5-divider-line {
        flex: 1 1 auto;
        border-top: 0.18cqi solid #c59b38;
    }
    .vip-a5-divider-dot {
        color: #c59b38;
        font-size: 1.2cqi;
        line-height: 1;
    }
    .vip-a5-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1cqi;
        font-family: 'Plus Jakarta Sans', Arial, sans-serif;
        font-size: 1.2cqi;
        color: #374151;
        margin-bottom: 0.45cqi;
    }
    .vip-a5-meta-side {
        flex: 1 1 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .vip-a5-pill {
        display: inline-block;
        background-color: #005b30;
        color: #f8e3a3;
        border: 0.14cqi solid #c59b38;
        padding: 0.28cqi 1.8cqi;
        font-family: 'Plus Jakarta Sans', Arial, sans-serif;
        font-size: 1.32cqi;
        font-weight: 700;
        letter-spacing: 0.3cqi;
        text-transform: uppercase;
        border-radius: 999px;
        white-space: nowrap;
    }
    .vip-a5-perihal {
        text-align: center;
        font-family: 'Plus Jakarta Sans', Arial, sans-serif;
        font-size: 1.28cqi;
        font-weight: 700;
        color: #143323;
        margin-bottom: 0.85cqi;
    }
    .vip-a5-recipient {
        border-left: 0.38cqi solid #c59b38;
        padding: 0.4cqi 0.9cqi 0.4cqi 1.3cqi;
        margin-bottom: 0.8cqi;
        background-color: rgba(247, 243, 230, 0.88);
        font-size: 1.38cqi;
        line-height: 1.26;
    }
    .vip-a5-recipient-name {
        font-weight: 700;
        color: #004d28;
        font-size: 1.48cqi;
    }
    .vip-a5-salutation {
        font-style: italic;
        font-weight: 700;
        font-size: 1.42cqi;
        color: #005b30;
        margin-bottom: 0.55cqi;
    }
    .vip-a5-body {
        text-align: justify;
        font-size: 1.4cqi;
        line-height: 1.28;
        color: #1f2937;
        margin-bottom: 0.65cqi;
    }
    .vip-a5-body p {
        margin: 0 0 0.65cqi 0;
    }
    .vip-a5-body p:last-child {
        margin-bottom: 0;
    }
    .vip-a5-body table {
        border-collapse: collapse;
        margin: 0.45cqi 0 0.65cqi 0 !important;
        font-size: 1.36cqi;
    }
    .vip-a5-body table.table-borderless,
    .vip-a5-body table[border="0"],
    .vip-a5-body table:not(.table-bordered):not([border="1"]) {
        width: auto !important;
        margin-left: 1.4cqi !important;
    }
    .vip-a5-body table.table-borderless td,
    .vip-a5-body table[border="0"] td,
    .vip-a5-body table:not(.table-bordered):not([border="1"]) td {
        border: none !important;
        padding: 0.14cqi 0.5cqi !important;
        vertical-align: top;
        line-height: 1.28;
    }
    .vip-a5-body table.table-borderless td:first-child,
    .vip-a5-body table[border="0"] td:first-child {
        width: 13.5cqi;
        font-weight: 700;
        color: #143323;
        white-space: nowrap;
    }
    .vip-a5-body table.table-borderless td:nth-child(2),
    .vip-a5-body table[border="0"] td:nth-child(2) {
        width: 1.8cqi;
        text-align: center;
    }
    .vip-a5-closing {
        font-style: italic;
        font-weight: 700;
        font-size: 1.38cqi;
        color: #005b30;
        margin-bottom: 0.7cqi;
    }
    .vip-a5-sig-org {
        text-align: center;
        font-family: 'Plus Jakarta Sans', Arial, sans-serif;
        font-weight: 700;
        font-size: 1.18cqi;
        letter-spacing: 0.06cqi;
        color: #004d28;
        margin-bottom: 0.25cqi;
    }
    .vip-a5-sig-grid {
        display: flex;
        text-align: center;
        align-items: flex-start;
    }
    .vip-a5-sig-col {
        width: 50%;
        padding: 0 2cqi;
    }
    .vip-a5-sig-box {
        height: 4.8cqi;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        position: relative;
    }
    .vip-a5-sig-box img.vip-sig-img {
        max-height: 5.8cqi;
        max-width: 17cqi;
        object-fit: contain;
        position: relative;
        z-index: 2;
    }
    .vip-a5-sig-box img.vip-stamp-img {
        position: absolute;
        width: 7.4cqi;
        height: 7.4cqi;
        object-fit: contain;
        pointer-events: none;
        z-index: 1;
        opacity: 0.86;
        left: 50%;
        margin-left: -7.6cqi;
        top: -0.9cqi;
    }
    .vip-a5-waiting {
        color: #8a948e;
        font-style: italic;
        font-size: 1.12cqi;
        align-self: center;
    }
    .vip-a5-signer-name {
        font-family: 'Plus Jakarta Sans', Arial, sans-serif;
        font-weight: 700;
        text-decoration: underline;
        font-size: 1.28cqi;
        color: #111827;
        margin-top: 0.2cqi;
    }
    .vip-a5-signer-pos {
        font-family: 'Plus Jakarta Sans', Arial, sans-serif;
        font-size: 1.14cqi;
        color: #374151;
    }
    .vip-a5-verify {
        display: flex;
        align-items: center;
        gap: 1.1cqi;
        width: 78%;
        margin: 0.7cqi auto 0 auto;
        padding-top: 0.65cqi;
        border-top: 0.12cqi dashed #c59b38;
    }
    .vip-a5-qr {
        width: 5.4cqi;
        height: 5.4cqi;
        border: 0.12cqi solid #cbd5e1;
        padding: 0.2cqi;
        background: #ffffff;
        flex-shrink: 0;
        object-fit: contain;
    }
    .vip-a5-verify-text {
        font-family: Arial, sans-serif;
        font-size: 1.02cqi;
        color: #52635a;
        line-height: 1.28;
        text-align: left;
    }
</style>

<!-- Pratinjau Kartu Undangan VIP (Skala Proporsional A5 Landscape 210 x 148 mm) -->
<div class="vip-a5-wrapper">
    <div class="d-flex align-items-center justify-content-between mb-2 small text-muted">
        <span><i class="bi bi-aspect-ratio me-1 text-success"></i> Pratinjau Kertas: <strong>A5 Landscape (210 &times; 148 mm)</strong></span>
        <span class="badge bg-dark text-warning border border-warning rounded-pill px-2.5">Undangan VIP</span>
    </div>

    <div class="vip-a5-sheet">
        <div class="vip-a5-outer-frame">
            <div class="vip-a5-inner-frame" style="background-image: url('{{ $vipBgUri }}');">
                <span class="vip-a5-corner vip-a5-corner-tl"></span>
                <span class="vip-a5-corner vip-a5-corner-tr"></span>
                <span class="vip-a5-corner vip-a5-corner-bl"></span>
                <span class="vip-a5-corner vip-a5-corner-br"></span>

                <img src="{{ asset('images/logo_isnu.png') }}" alt="" aria-hidden="true" class="vip-a5-watermark">

                <div class="vip-a5-content">
                    <div>
                        <!-- Logo ISNU Diperbesar di Tengah Atas -->
                        <div class="vip-a5-header">
                            <img src="{{ asset('images/logo_isnu.png') }}" alt="Logo ISNU" class="vip-a5-logo">
                            @if($letter->isLevelPac())
                                <div class="vip-a5-org-level">PIMPINAN ANAK CABANG</div>
                                <div class="vip-a5-org-name">
                                    IKATAN SARJANA NAHDLATUL ULAMA KECAMATAN {{ strtoupper($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? 'SURABAYA')) }}
                                </div>
                            @else
                                <div class="vip-a5-org-level">PIMPINAN CABANG</div>
                                <div class="vip-a5-org-name">IKATAN SARJANA NAHDLATUL ULAMA KOTA SURABAYA</div>
                            @endif
                            <div class="vip-a5-org-address">
                                Jalan Bubutan VI/2 Surabaya &bull; www.isnusurabaya.or.id &bull; isnukotasurabaya@gmail.com
                            </div>
                            <div class="vip-a5-divider">
                                <span class="vip-a5-divider-line"></span>
                                <span class="vip-a5-divider-dot">&bull;</span>
                                <span class="vip-a5-divider-line"></span>
                            </div>
                        </div>

                        <!-- Baris Nomor, Pill Undangan VIP & Tanggal -->
                        <div class="vip-a5-meta">
                            <div class="vip-a5-meta-side text-start">
                                No: <strong style="color: #111827;">{{ $letter->formatted_letter_number }}</strong>
                            </div>
                            <div class="text-center">
                                <span class="vip-a5-pill">UNDANGAN VIP</span>
                            </div>
                            <div class="vip-a5-meta-side text-end">
                                {{ $letter->kota_asal ?? 'Surabaya' }}, {{ $letter->formatted_date_letter }}
                            </div>
                        </div>

                        @if(! empty($letter->perihal))
                            <div class="vip-a5-perihal">{{ $letter->perihal }}</div>
                        @endif

                        <!-- Penerima Tamu VIP -->
                        <div class="vip-a5-recipient">
                            <span style="color: #4b5563;">Kepada Yang Terhormat,</span>
                            <span class="vip-a5-recipient-name">{{ $letter->tujuan_surat }}</span><br>
                            <span style="color: #4b5563;">di</span> <u style="font-weight: 700; color: #1b2a22;">{{ $letter->kota_tujuan ?? 'Surabaya' }}</u>
                        </div>

                        <!-- Salam Pembuka -->
                        <div class="vip-a5-salutation">
                            Assalamu'alaikum Warahmatullahi Wabarakatuh
                        </div>

                        <!-- Isi Undangan -->
                        <div class="vip-a5-body letter-preview-body">
                            @if(str_contains((string) $letter->isi_surat, '<') && str_contains((string) $letter->isi_surat, '>'))
                                {!! $letter->isi_surat !!}
                            @else
                                {!! nl2br(e((string) $letter->isi_surat)) !!}
                            @endif
                        </div>

                        <!-- Salam Penutup -->
                        <div class="vip-a5-closing">
                            Wallahul Muwaffiq Ila Aqwamith Thariq &mdash; Wassalamu'alaikum Warahmatullahi Wabarakatuh
                        </div>
                    </div>

                    <!-- Blok Tanda Tangan 2 Kolom & QR Verifikasi -->
                    <div>
                        <div class="vip-a5-sig-org">
                            @if($letter->isLevelPac())
                                PIMPINAN ANAK CABANG IKATAN SARJANA NAHDLATUL ULAMA KECAMATAN {{ strtoupper($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? 'SURABAYA')) }}
                            @else
                                PIMPINAN CABANG IKATAN SARJANA NAHDLATUL ULAMA KOTA SURABAYA
                            @endif
                        </div>

                        <div class="vip-a5-sig-grid">
                            <!-- Kolom Ketua -->
                            <div class="vip-a5-sig-col">
                                <div class="vip-a5-sig-box">
                                    @if($letter->chairman_signed_at)
                                        @php $chairSig = $letter->chairman_signature_url; @endphp
                                        @if($chairSig)
                                            <img src="{{ $chairSig }}" alt="TTD Ketua" class="vip-sig-img">
                                        @else
                                            <div class="vip-a5-waiting" style="color: #006837;">(Telah Ditandatangani Digital)</div>
                                        @endif
                                    @else
                                        <div class="vip-a5-waiting">(Menunggu TTD Digital Ketua)</div>
                                    @endif
                                </div>
                                <div class="vip-a5-signer-name">{{ $letter->chairman_name ?? '....................................' }}</div>
                                <div class="vip-a5-signer-pos">{{ $letter->chairman_position ?? 'Ketua' }}</div>
                            </div>

                            <!-- Kolom Sekretaris -->
                            <div class="vip-a5-sig-col">
                                <div class="vip-a5-sig-box">
                                    @if($letter->secretary_signed_at)
                                        @php
                                            $secSig = $letter->secretary_signature_url;
                                            $stampUrl = $letter->stamp_url;
                                        @endphp
                                        @if($secSig)
                                            <img src="{{ $secSig }}" alt="TTD Sekretaris" class="vip-sig-img">
                                        @else
                                            <div class="vip-a5-waiting" style="color: #006837;">(Telah Ditandatangani Digital)</div>
                                        @endif
                                        @if($stampUrl)
                                            <img src="{{ $stampUrl }}" alt="Stempel Resmi" class="vip-stamp-img">
                                        @endif
                                    @else
                                        <div class="vip-a5-waiting">(Menunggu TTD Digital Sekretaris)</div>
                                    @endif
                                </div>
                                <div class="vip-a5-signer-name">{{ $letter->secretary_name ?? '....................................' }}</div>
                                <div class="vip-a5-signer-pos">{{ $letter->secretary_position ?? 'Sekretaris' }}</div>
                            </div>
                        </div>

                        <!-- QR Verifikasi -->
                        <div class="vip-a5-verify">
                            @php $verifyQr = $letter->verification_qr_data_url; @endphp
                            @if($verifyQr)
                                <img src="{{ $verifyQr }}" alt="QR Verifikasi Dokumen" class="vip-a5-qr">
                            @else
                                <div class="vip-a5-qr d-flex align-items-center justify-content-center text-muted">
                                    <i class="bi bi-qr-code"></i>
                                </div>
                            @endif
                            <div class="vip-a5-verify-text">
                                <strong style="color: #111827; display: block;">Verifikasi Keaslian Dokumen</strong>
                                Undangan resmi diterbitkan melalui SIKAP-ISNU. Pindai QRCode ini untuk verifikasi keaslian dokumen. Kode Surat: {{ $letter->letter_code }}.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
