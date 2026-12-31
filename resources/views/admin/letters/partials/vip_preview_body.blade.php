@php
    $vipBgUri = app(\App\Services\LetterService::class)->buildVipBackgroundDataUri();
@endphp
<!-- Pratinjau Kartu Undangan VIP Elegan (Format A5 Landscape, Logo ISNU Besar di Tengah Atas) -->
<div class="mx-auto" style="max-width: 820px;">
    <div class="d-flex align-items-center justify-content-between mb-2 small text-muted">
        <span><i class="bi bi-aspect-ratio me-1 text-success"></i> Format Cetak: <strong>A5 Landscape (210 &times; 148 mm)</strong></span>
        <span class="badge bg-dark text-warning border border-warning rounded-pill px-2.5">Undangan VIP</span>
    </div>

    <div class="shadow-sm position-relative" style="border: 3.5px solid #005b30; padding: 5px; background-color: #fffef9; border-radius: 6px;">
        <div class="position-relative overflow-hidden" style="border: 1.5px solid #c59b38; padding: 22px 32px 18px 32px; background-color: #fdfbf4; background-image: url('{{ $vipBgUri }}'); background-size: 100% 100%; background-repeat: no-repeat; font-family: 'Times New Roman', Georgia, serif;">
            <!-- Aksen Sudut Hijau -->
            <span style="position: absolute; top: 0; left: 0; width: 22px; height: 22px; border-top: 4px solid #005b30; border-left: 4px solid #005b30; pointer-events: none;"></span>
            <span style="position: absolute; top: 0; right: 0; width: 22px; height: 22px; border-top: 4px solid #005b30; border-right: 4px solid #005b30; pointer-events: none;"></span>
            <span style="position: absolute; bottom: 0; left: 0; width: 22px; height: 22px; border-bottom: 4px solid #005b30; border-left: 4px solid #005b30; pointer-events: none;"></span>
            <span style="position: absolute; bottom: 0; right: 0; width: 22px; height: 22px; border-bottom: 4px solid #005b30; border-right: 4px solid #005b30; pointer-events: none;"></span>

            <!-- Watermark Halus Logo ISNU -->
            <img src="{{ asset('images/logo_isnu.png') }}" alt="" aria-hidden="true"
                 style="position: absolute; top: 52%; left: 50%; transform: translate(-50%, -50%); width: 190px; height: 190px; object-fit: contain; opacity: 0.055; pointer-events: none;">

            <div class="position-relative" style="z-index: 2;">
                <!-- Logo ISNU Diperbesar di Tengah Atas -->
                <div class="text-center mb-3">
                    <img src="{{ asset('images/logo_isnu.png') }}" alt="Logo ISNU" style="height: 76px; width: auto;" class="mb-2">
                    @if($letter->isLevelPac())
                        <div class="text-uppercase fw-bold" style="font-family: 'Trebuchet MS', 'Plus Jakarta Sans', sans-serif; font-size: 0.76rem; letter-spacing: 2.2px; color: #9e7724;">
                            PIMPINAN ANAK CABANG
                        </div>
                        <div class="text-uppercase fw-bold" style="font-family: 'Trebuchet MS', 'Plus Jakarta Sans', sans-serif; font-size: 1.08rem; letter-spacing: 0.5px; color: #004d28;">
                            IKATAN SARJANA NAHDLATUL ULAMA KECAMATAN {{ strtoupper($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? 'SURABAYA')) }}
                        </div>
                    @else
                        <div class="text-uppercase fw-bold" style="font-family: 'Trebuchet MS', 'Plus Jakarta Sans', sans-serif; font-size: 0.76rem; letter-spacing: 2.2px; color: #9e7724;">
                            PIMPINAN CABANG
                        </div>
                        <div class="text-uppercase fw-bold" style="font-family: 'Trebuchet MS', 'Plus Jakarta Sans', sans-serif; font-size: 1.08rem; letter-spacing: 0.5px; color: #004d28;">
                            IKATAN SARJANA NAHDLATUL ULAMA KOTA SURABAYA
                        </div>
                    @endif
                    <div class="text-muted mt-0.5" style="font-family: Arial, sans-serif; font-size: 0.72rem;">
                        Jalan Bubutan VI/2 Surabaya &bull; www.isnusurabaya.or.id &bull; isnukotasurabaya@gmail.com
                    </div>

                    <!-- Garis Pemisah Emas dengan Aksen Berlian -->
                    <div class="d-flex align-items-center justify-content-center gap-2 mx-auto mt-2" style="max-width: 75%;">
                        <div class="flex-grow-1" style="border-top: 1.5px solid #c59b38;"></div>
                        <span style="color: #c59b38; font-size: 0.7rem; line-height: 1;">&#9670;</span>
                        <div class="flex-grow-1" style="border-top: 1.5px solid #c59b38;"></div>
                    </div>
                </div>

                <!-- Baris Nomor, Pill Undangan VIP & Tanggal -->
                <div class="row align-items-center mb-2 small" style="font-family: 'Plus Jakarta Sans', Arial, sans-serif;">
                    <div class="col-md-4 text-md-start text-center text-secondary">
                        No: <strong class="text-dark">{{ $letter->formatted_letter_number }}</strong>
                    </div>
                    <div class="col-md-4 text-center my-1 my-md-0">
                        <span class="d-inline-block fw-bold text-uppercase px-3 py-1 rounded-pill"
                              style="background-color: #005b30; color: #f8e3a3; border: 1px solid #c59b38; letter-spacing: 2px; font-size: 0.85rem;">
                            UNDANGAN VIP
                        </span>
                    </div>
                    <div class="col-md-4 text-md-end text-center text-secondary">
                        {{ $letter->kota_asal ?? 'Surabaya' }}, {{ $letter->formatted_date_letter }}
                    </div>
                </div>

                @if(! empty($letter->perihal))
                    <div class="text-center fw-bold mb-3" style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #143323; font-size: 0.92rem;">
                        {{ $letter->perihal }}
                    </div>
                @endif

                <!-- Penerima Tamu VIP dengan Aksen Garis Emas -->
                <div class="mb-2 ps-3 py-1" style="border-left: 3px solid #c59b38; background-color: rgba(255, 255, 255, 0.55); font-size: 0.92rem; line-height: 1.4;">
                    <span class="text-secondary small">Kepada Yang Terhormat,</span>
                    <strong style="color: #004d28;">{{ $letter->tujuan_surat }}</strong><br>
                    <span class="text-secondary small">di</span> <u class="fw-semibold text-dark">{{ $letter->kota_tujuan ?? 'Surabaya' }}</u>
                </div>

                <!-- Salam Pembuka -->
                <div class="fst-italic fw-bold mb-2" style="color: #005b30; font-size: 0.92rem;">
                    Assalamu'alaikum Warahmatullahi Wabarakatuh
                </div>

                <!-- Isi Undangan -->
                <div class="letter-preview-body vip-letter-body text-justify mb-2" style="font-size: 0.9rem; line-height: 1.48;">
                    @if(str_contains((string) $letter->isi_surat, '<') && str_contains((string) $letter->isi_surat, '>'))
                        {!! $letter->isi_surat !!}
                    @else
                        {!! nl2br(e((string) $letter->isi_surat)) !!}
                    @endif
                </div>

                <!-- Salam Penutup -->
                <div class="fst-italic fw-bold mb-3" style="color: #005b30; font-size: 0.88rem;">
                    Wallahul Muwaffiq Ila Aqwamith Thariq &mdash; Wassalamu'alaikum Warahmatullahi Wabarakatuh
                </div>

                <!-- Blok Tanda Tangan 2 Kolom -->
                <div class="text-center fw-bold small mb-2" style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #004d28; letter-spacing: 0.4px;">
                    @if($letter->isLevelPac())
                        PIMPINAN ANAK CABANG IKATAN SARJANA NAHDLATUL ULAMA KECAMATAN {{ strtoupper($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? 'SURABAYA')) }}
                    @else
                        PIMPINAN CABANG IKATAN SARJANA NAHDLATUL ULAMA KOTA SURABAYA
                    @endif
                </div>

                <div class="row text-center g-3">
                    <!-- Kolom Ketua -->
                    <div class="col-6">
                        <div class="d-flex align-items-center justify-content-center" style="height: 66px;">
                            @if($letter->chairman_signed_at)
                                @php $chairSig = $letter->chairman_signature_url; @endphp
                                @if($chairSig)
                                    <img src="{{ $chairSig }}" alt="TTD Ketua" style="max-height: 76px; max-width: 180px; object-fit: contain;">
                                @else
                                    <div class="p-2 border rounded-3 bg-success-subtle text-success small fw-semibold">
                                        <i class="bi bi-patch-check-fill me-1"></i> Sah &amp; Ditandatangani
                                    </div>
                                @endif
                            @else
                                <div class="px-3 py-2 border rounded-3 bg-white bg-opacity-75 text-muted small fst-italic">
                                    Belum TTD Ketua
                                </div>
                            @endif
                        </div>
                        <div class="fw-bold text-decoration-underline small" style="font-family: 'Plus Jakarta Sans', Arial, sans-serif;">{{ $letter->chairman_name ?? '....................................' }}</div>
                        <div class="text-dark" style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; font-size: 0.78rem;">{{ $letter->chairman_position ?? 'Ketua' }}</div>
                    </div>

                    <!-- Kolom Sekretaris -->
                    <div class="col-6">
                        <div class="d-flex align-items-center justify-content-center position-relative" style="height: 66px;">
                            @if($letter->secretary_signed_at)
                                @php
                                    $secSig = $letter->secretary_signature_url;
                                    $stampUrl = $letter->stamp_url;
                                @endphp
                                @if($secSig)
                                    <img src="{{ $secSig }}" alt="TTD Sekretaris" style="max-height: 76px; max-width: 180px; object-fit: contain; position: relative; z-index: 1;">
                                @else
                                    <div class="p-2 border rounded-3 bg-success-subtle text-success small fw-semibold" style="position: relative; z-index: 1;">
                                        <i class="bi bi-patch-check-fill me-1"></i> Sah &amp; Ditandatangani
                                    </div>
                                @endif
                                @if($stampUrl)
                                    <img src="{{ $stampUrl }}" alt="Stempel Resmi"
                                         style="position: absolute; width: 86px; height: 86px; object-fit: contain; pointer-events: none; z-index: 2; opacity: 0.88; transform: translate(-24%, -6%) rotate(-8deg);">
                                @endif
                            @else
                                <div class="px-3 py-2 border rounded-3 bg-white bg-opacity-75 text-muted small fst-italic">
                                    Belum TTD Sekretaris
                                </div>
                            @endif
                        </div>
                        <div class="fw-bold text-decoration-underline small" style="font-family: 'Plus Jakarta Sans', Arial, sans-serif;">{{ $letter->secretary_name ?? '....................................' }}</div>
                        <div class="text-dark" style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; font-size: 0.78rem;">{{ $letter->secretary_position ?? 'Sekretaris' }}</div>
                    </div>
                </div>

                <!-- QR Verifikasi -->
                <div class="d-flex align-items-center justify-content-center gap-3 mt-3 pt-2" style="border-top: 1px dashed #c59b38;">
                    <div class="flex-shrink-0 bg-white p-1.5 border rounded-2 shadow-sm d-flex align-items-center justify-content-center">
                        @php $verifyQr = $letter->verification_qr_data_url; @endphp
                        @if($verifyQr)
                            <img src="{{ $verifyQr }}" alt="QR Verifikasi Dokumen" style="width: 72px; height: 72px; object-fit: contain;">
                        @else
                            <i class="bi bi-qr-code text-muted fs-2"></i>
                        @endif
                    </div>
                    <div class="text-muted text-start" style="font-family: Arial, sans-serif; font-size: 0.76rem; line-height: 1.4; max-width: 520px;">
                        <strong class="text-dark d-block">Verifikasi Keaslian Dokumen</strong>
                        Undangan resmi diterbitkan melalui SIKAP-ISNU. Pindai QRCode ini untuk verifikasi keaslian dokumen. Kode Surat: {{ $letter->letter_code }}.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<style>
    .vip-letter-body table.table-borderless,
    .vip-letter-body table[border="0"] {
        width: auto !important;
        margin: 6px 0 8px 12px !important;
    }
    .vip-letter-body table.table-borderless td:first-child,
    .vip-letter-body table[border="0"] td:first-child {
        min-width: 118px;
        font-weight: 600;
        color: #143323;
        white-space: nowrap;
    }
    .vip-letter-body table.table-borderless td:nth-child(2),
    .vip-letter-body table[border="0"] td:nth-child(2) {
        width: 18px;
        text-align: center;
    }
</style>
