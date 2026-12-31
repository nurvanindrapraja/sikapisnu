<!-- Pratinjau Kartu Undangan VIP (Format A5 Landscape, Logo ISNU di Tengah Atas) -->
<div class="mx-auto" style="max-width: 780px;">
    <div class="d-flex align-items-center justify-content-between mb-2 small text-muted">
        <span><i class="bi bi-aspect-ratio me-1 text-success"></i> Format Cetak: <strong>A5 Landscape (210 &times; 148 mm)</strong></span>
        <span class="badge bg-dark text-warning border border-warning rounded-pill px-2.5">Undangan VIP</span>
    </div>

    <div style="border: 3px solid #006837; padding: 4px; background-color: #fffef9; border-radius: 6px;" class="shadow-sm">
        <div style="border: 1.5px solid #c9a227; padding: 18px 24px 16px 24px; background-color: #fffef9; font-family: 'Times New Roman', Times, serif;">
            <!-- Logo ISNU di Tengah Atas -->
            <div class="text-center pb-2 mb-3" style="border-bottom: 1.5px solid #c9a227;">
                <img src="{{ asset('images/logo_isnu.png') }}" alt="Logo ISNU" style="height: 54px; width: auto;" class="mb-1">
                @if($letter->isLevelPac())
                    <div class="text-uppercase fw-bold" style="font-family: 'Trebuchet MS', 'Plus Jakarta Sans', sans-serif; font-size: 0.78rem; letter-spacing: 1.5px; color: #006837;">
                        PIMPINAN ANAK CABANG
                    </div>
                    <div class="text-uppercase fw-bold" style="font-family: 'Trebuchet MS', 'Plus Jakarta Sans', sans-serif; font-size: 1.05rem; color: #004d28;">
                        IKATAN SARJANA NAHDLATUL ULAMA KECAMATAN {{ strtoupper($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? 'SURABAYA')) }}
                    </div>
                @else
                    <div class="text-uppercase fw-bold" style="font-family: 'Trebuchet MS', 'Plus Jakarta Sans', sans-serif; font-size: 0.78rem; letter-spacing: 1.5px; color: #006837;">
                        PIMPINAN CABANG
                    </div>
                    <div class="text-uppercase fw-bold" style="font-family: 'Trebuchet MS', 'Plus Jakarta Sans', sans-serif; font-size: 1.05rem; color: #004d28;">
                        IKATAN SARJANA NAHDLATUL ULAMA KOTA SURABAYA
                    </div>
                @endif
                <div class="text-muted" style="font-family: Arial, sans-serif; font-size: 0.72rem;">
                    Jalan Bubutan VI/2 Surabaya &bull; Website: www.isnusurabaya.or.id &bull; Email: isnukotasurabaya@gmail.com
                </div>
            </div>

            <!-- Baris Nomor, Judul Undangan VIP & Tanggal -->
            <div class="row align-items-center mb-2 small">
                <div class="col-md-4 text-md-start text-center text-secondary">
                    No: <strong class="text-dark">{{ $letter->formatted_letter_number }}</strong>
                </div>
                <div class="col-md-4 text-center">
                    <span class="fw-bold text-uppercase" style="font-family: 'Trebuchet MS', sans-serif; color: #006837; letter-spacing: 1.8px; font-size: 1rem;">
                        UNDANGAN VIP
                    </span>
                </div>
                <div class="col-md-4 text-md-end text-center text-secondary">
                    {{ $letter->kota_asal ?? 'Surabaya' }}, {{ $letter->formatted_date_letter }}
                </div>
            </div>

            @if(!empty($letter->perihal))
                <div class="text-center fw-bold text-dark mb-3" style="font-size: 0.94rem;">
                    Perihal: {{ $letter->perihal }}
                </div>
            @endif

            <!-- Penerima VIP -->
            <div class="mb-2" style="font-size: 0.92rem; line-height: 1.4;">
                Kepada Yang Terhormat, <strong>{{ $letter->tujuan_surat }}</strong><br>
                di <u>{{ $letter->kota_tujuan ?? 'Surabaya' }}</u>
            </div>

            <!-- Salam Pembuka -->
            <div class="fst-italic fw-bold mb-2" style="color: #004d28; font-size: 0.92rem;">
                Assalamu'alaikum Warahmatullahi Wabarakatuh
            </div>

            <!-- Isi Undangan -->
            <div class="letter-preview-body text-justify mb-2" style="font-size: 0.92rem; line-height: 1.5;">
                @if(str_contains((string) $letter->isi_surat, '<') && str_contains((string) $letter->isi_surat, '>'))
                    {!! $letter->isi_surat !!}
                @else
                    {!! nl2br(e((string) $letter->isi_surat)) !!}
                @endif
            </div>

            <!-- Salam Penutup -->
            <div class="fst-italic fw-bold mb-3" style="color: #004d28; font-size: 0.9rem;">
                Wallahul Muwaffiq Ila Aqwamith Thariq &mdash; Wassalamu'alaikum Warahmatullahi Wabarakatuh
            </div>

            <!-- Blok Tanda Tangan 2 Kolom -->
            <div class="text-center fw-bold small mb-2" style="color: #004d28;">
                @if($letter->isLevelPac())
                    PIMPINAN ANAK CABANG IKATAN SARJANA NAHDLATUL ULAMA KECAMATAN {{ strtoupper($letter->pac_kecamatan_name ?: ($letter->pac?->name ?? 'SURABAYA')) }}
                @else
                    PIMPINAN CABANG IKATAN SARJANA NAHDLATUL ULAMA KOTA SURABAYA
                @endif
            </div>

            <div class="row text-center g-3">
                <!-- Kolom Ketua -->
                <div class="col-6">
                    <div class="d-flex align-items-center justify-content-center" style="height: 68px;">
                        @if($letter->chairman_signed_at)
                            @php $chairSig = $letter->chairman_signature_url; @endphp
                            @if($chairSig)
                                <img src="{{ $chairSig }}" alt="TTD Ketua" style="max-height: 78px; max-width: 180px; object-fit: contain;">
                            @else
                                <div class="p-2 border rounded-3 bg-success-subtle text-success small fw-semibold">
                                    <i class="bi bi-patch-check-fill me-1"></i> Sah &amp; Ditandatangani
                                </div>
                            @endif
                        @else
                            <div class="px-3 py-2 border rounded-3 bg-light text-muted small fst-italic">
                                Belum TTD Ketua
                            </div>
                        @endif
                    </div>
                    <div class="fw-bold text-decoration-underline small">{{ $letter->chairman_name ?? '....................................' }}</div>
                    <div class="text-dark" style="font-size: 0.78rem;">{{ $letter->chairman_position ?? 'Ketua' }}</div>
                </div>

                <!-- Kolom Sekretaris -->
                <div class="col-6">
                    <div class="d-flex align-items-center justify-content-center position-relative" style="height: 68px;">
                        @if($letter->secretary_signed_at)
                            @php
                                $secSig = $letter->secretary_signature_url;
                                $stampUrl = $letter->stamp_url;
                            @endphp
                            @if($secSig)
                                <img src="{{ $secSig }}" alt="TTD Sekretaris" style="max-height: 78px; max-width: 180px; object-fit: contain; position: relative; z-index: 1;">
                            @else
                                <div class="p-2 border rounded-3 bg-success-subtle text-success small fw-semibold" style="position: relative; z-index: 1;">
                                    <i class="bi bi-patch-check-fill me-1"></i> Sah &amp; Ditandatangani
                                </div>
                            @endif
                            @if($stampUrl)
                                <img src="{{ $stampUrl }}" alt="Stempel Resmi"
                                     style="position: absolute; width: 88px; height: 88px; object-fit: contain; pointer-events: none; z-index: 2; opacity: 0.88; transform: translate(-24%, -6%) rotate(-8deg);">
                            @endif
                        @else
                            <div class="px-3 py-2 border rounded-3 bg-light text-muted small fst-italic">
                                Belum TTD Sekretaris
                            </div>
                        @endif
                    </div>
                    <div class="fw-bold text-decoration-underline small">{{ $letter->secretary_name ?? '....................................' }}</div>
                    <div class="text-dark" style="font-size: 0.78rem;">{{ $letter->secretary_position ?? 'Sekretaris' }}</div>
                </div>
            </div>

            <!-- QR Verifikasi -->
            <div class="d-flex align-items-center justify-content-center gap-2 mt-3 pt-2" style="border-top: 1px dashed #cbd5e1;">
                <div class="flex-shrink-0 bg-white p-1 border rounded-2 d-flex align-items-center justify-content-center">
                    @php $verifyQr = $letter->verification_qr_data_url; @endphp
                    @if($verifyQr)
                        <img src="{{ $verifyQr }}" alt="QR Verifikasi Dokumen" style="width: 44px; height: 44px; object-fit: contain;">
                    @else
                        <i class="bi bi-qr-code text-muted fs-4"></i>
                    @endif
                </div>
                <div class="text-muted text-start" style="font-family: Arial, sans-serif; font-size: 0.72rem; line-height: 1.35; max-width: 520px;">
                    Undangan resmi diterbitkan melalui SIKAP-ISNU. Pindai QRCode untuk verifikasi keaslian dokumen. Kode Surat: {{ $letter->letter_code }}.
                </div>
            </div>
        </div>
    </div>
</div>
