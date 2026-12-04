<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventPresence;
use App\Models\Letter;
use App\Models\Pac;
use App\Models\Position;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EventCertificateService
{
    /**
     * Terbitkan nomor sertifikat dan token verifikasi secara otomatis jika belum tersedia.
     */
    public function issueCertificate(EventPresence $presence): EventPresence
    {
        $presence->loadMissing(['event.section.pac', 'event.workgroup.pac', 'event.program.section.pac', 'event.program.workgroup.pac']);

        $dirty = false;

        if (empty($presence->certificate_token)) {
            $presence->certificate_token = $this->generateUniqueToken();
            $dirty = true;
        }

        if (empty($presence->certificate_number) && $presence->event) {
            $presence->certificate_number = $this->generateCertificateNumber($presence->event);
            $dirty = true;
        }

        if (empty($presence->certificate_issued_at)) {
            $presence->certificate_issued_at = now();
            $dirty = true;
        }

        if ($dirty) {
            $presence->save();
        }

        return $presence;
    }

    /**
     * Terbitkan sertifikat untuk seluruh peserta presensi pada suatu kegiatan.
     */
    public function issueCertificatesForEvent(Event $event): int
    {
        $issued = 0;
        $presences = $event->presences()->orderBy('attended_at')->orderBy('id')->get();

        foreach ($presences as $presence) {
            $hadNumber = ! empty($presence->certificate_number) && ! empty($presence->certificate_token);
            $this->issueCertificate($presence);
            if (! $hadNumber) {
                $issued++;
            }
        }

        return $issued;
    }

    /**
     * Generate nomor sertifikat otomatis berformat resmi ISNU.
     * Contoh PC:  001/SERT/PC-ISNU-SBY/XII/2026
     * Contoh PAC: 001/SERT/PAC-GUNUNGANYAR/XII/2026
     */
    public function generateCertificateNumber(Event $event): string
    {
        $pac = $this->resolveOrganizerPac($event);
        $date = $event->event_date ? Carbon::parse($event->event_date) : now();
        $romanMonth = Letter::getRomanMonth((int) $date->format('n'));
        $year = $date->format('Y');

        if ($pac) {
            $rawCode = ! empty($pac->code)
                ? (string) $pac->code
                : 'PAC-'.Str::slug((string) ($pac->kecamatan ?: $pac->name), '');
            $orgCode = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $rawCode) ?: 'PAC-ISNU');
        } else {
            $orgCode = 'PC-ISNU-SBY';
        }

        $suffix = "/SERT/{$orgCode}/{$romanMonth}/{$year}";

        $existingNumbers = EventPresence::whereNotNull('certificate_number')
            ->where('certificate_number', 'like', '%'.$suffix)
            ->pluck('certificate_number');

        $maxSeq = 0;
        foreach ($existingNumbers as $num) {
            $firstPart = explode('/', (string) $num)[0] ?? '';
            if (is_numeric($firstPart)) {
                $maxSeq = max($maxSeq, (int) $firstPart);
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = sprintf('%03d%s', $nextSeq, $suffix);
            $exists = EventPresence::where('certificate_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Menentukan PAC penyelenggara jika kegiatan diampu oleh Seksi/Pokja tingkat PAC ISNU.
     * Mengembalikan null jika penyelenggara adalah PC ISNU Kota Surabaya.
     */
    public function resolveOrganizerPac(Event $event): ?Pac
    {
        $event->loadMissing(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac']);

        if ($event->section && in_array($event->section->level, ['PAC ISNU', 'PAC'], true) && $event->section->pac) {
            return $event->section->pac;
        }

        if ($event->workgroup && in_array($event->workgroup->level, ['PAC ISNU', 'PAC'], true) && $event->workgroup->pac) {
            return $event->workgroup->pac;
        }

        if ($event->program?->section && in_array($event->program->section->level, ['PAC ISNU', 'PAC'], true) && $event->program->section->pac) {
            return $event->program->section->pac;
        }

        if ($event->program?->workgroup && in_array($event->program->workgroup->level, ['PAC ISNU', 'PAC'], true) && $event->program->workgroup->pac) {
            return $event->program->workgroup->pac;
        }

        return null;
    }

    /**
     * Mengambil data penyelenggara, nama & TTD Ketua dan Sekretaris, serta stempel resmi penyelenggara.
     *
     * @return array<string, mixed>
     */
    public function resolveOrganizerAndSigners(Event $event): array
    {
        $pac = $this->resolveOrganizerPac($event);

        if ($pac) {
            $pacNameClean = trim((string) preg_replace('/^(PAC\s+ISNU\s+|PAC\s+)/i', '', trim((string) $pac->name)));
            $kecName = trim((string) ($pac->kecamatan ?: $pacNameClean));
            $organizerShort = $pac->display_name;
            $organizerName = $pac->display_name.' Kota Surabaya';

            $chairPosition = Position::with('member.user')
                ->where('is_active', true)
                ->where('position_title', 'Ketua')
                ->whereIn('level', ['PAC', 'PAC ISNU', 'Kecamatan'])
                ->where('pac_id', $pac->id)
                ->latest('id')
                ->first();

            $secPosition = Position::with('member.user')
                ->where('is_active', true)
                ->where('position_title', 'Sekretaris')
                ->whereIn('level', ['PAC', 'PAC ISNU', 'Kecamatan'])
                ->where('pac_id', $pac->id)
                ->latest('id')
                ->first();

            $stampDataUri = $this->resolvePacStampDataUri($pac, $secPosition?->member?->user?->stamp_path);

            return [
                'is_pac' => true,
                'pac' => $pac,
                'organizer_title_line1' => 'PIMPINAN ANAK CABANG',
                'organizer_title_line2' => 'IKATAN SARJANA NAHDLATUL ULAMA',
                'organizer_title_line3' => 'KECAMATAN '.strtoupper($kecName).' KOTA SURABAYA',
                'organizer_name' => $organizerName,
                'organizer_short' => $organizerShort,
                'chairman_label' => 'Ketua '.$organizerShort,
                'secretary_label' => 'Sekretaris '.$organizerShort,
                'chairman_role_label' => 'Ketua',
                'secretary_role_label' => 'Sekretaris',
                'chairman_name' => $chairPosition?->member?->full_name ?? '....................................',
                'secretary_name' => $secPosition?->member?->full_name ?? '....................................',
                'chairman_signature_data_uri' => $this->resolveOfficerSignatureDataUri($chairPosition, 'chairman', $pac),
                'secretary_signature_data_uri' => $this->resolveOfficerSignatureDataUri($secPosition, 'secretary', $pac),
                'stamp_data_uri' => $stampDataUri,
            ];
        }

        // Penyelenggara tingkat PC ISNU Kota Surabaya
        $chairPosition = Position::with('member.user')
            ->where('is_active', true)
            ->where('position_title', 'Ketua')
            ->whereIn('level', ['Kota', 'PC', 'PC ISNU'])
            ->whereNull('pac_id')
            ->latest('id')
            ->first();

        $secPosition = Position::with('member.user')
            ->where('is_active', true)
            ->where('position_title', 'Sekretaris')
            ->whereIn('level', ['Kota', 'PC', 'PC ISNU'])
            ->whereNull('pac_id')
            ->latest('id')
            ->first();

        $stampDataUri = $this->resolvePcStampDataUri($secPosition?->member?->user?->stamp_path);

        return [
            'is_pac' => false,
            'pac' => null,
            'organizer_title_line1' => 'PIMPINAN CABANG',
            'organizer_title_line2' => 'IKATAN SARJANA NAHDLATUL ULAMA',
            'organizer_title_line3' => 'KOTA SURABAYA',
            'organizer_name' => 'PC ISNU Kota Surabaya',
            'organizer_short' => 'PC ISNU Kota Surabaya',
            'chairman_label' => 'Ketua PC ISNU Kota Surabaya',
            'secretary_label' => 'Sekretaris PC ISNU Kota Surabaya',
            'chairman_role_label' => 'Ketua',
            'secretary_role_label' => 'Sekretaris',
            'chairman_name' => $chairPosition?->member?->full_name ?? '....................................',
            'secretary_name' => $secPosition?->member?->full_name ?? '....................................',
            'chairman_signature_data_uri' => $this->resolveOfficerSignatureDataUri($chairPosition, 'chairman', null),
            'secretary_signature_data_uri' => $this->resolveOfficerSignatureDataUri($secPosition, 'secretary', null),
            'stamp_data_uri' => $stampDataUri,
        ];
    }

    /**
     * Format tanggal pelaksanaan dalam Bahasa Indonesia (contoh: 3 Desember 2026).
     */
    public function formatIndonesianDate(?Carbon $date): string
    {
        if (! $date) {
            return '-';
        }

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $date->format('j').' '.($months[(int) $date->format('n')] ?? $date->format('F')).' '.$date->format('Y');
    }

    /**
     * Menyusun payload lengkap untuk render PDF maupun halaman verifikasi sertifikat.
     *
     * @return array<string, mixed>
     */
    public function buildViewData(EventPresence $presence): array
    {
        $presence = $this->issueCertificate($presence);
        $event = $presence->event;
        $organizer = $this->resolveOrganizerAndSigners($event);

        $logoDataUri = $this->publicFileToDataUri(public_path('images/logo_isnu.png'));
        $backgroundDataUri = $this->resolveCertificateBackgroundDataUri();
        $verificationUrl = route('event.certificate.verify', $presence->certificate_token);
        $qrDataUri = $this->generateQrDataUri($verificationUrl);

        return array_merge($organizer, [
            'event' => $event,
            'presence' => $presence,
            'formattedEventDate' => $this->formatIndonesianDate($event->event_date),
            'logoDataUri' => $logoDataUri,
            'backgroundDataUri' => $backgroundDataUri,
            'qrDataUri' => $qrDataUri,
            'verificationUrl' => $verificationUrl,
        ]);
    }

    /**
     * Menyusun payload contoh (in-memory, tanpa menyimpan ke database) untuk preview sertifikat kegiatan.
     *
     * @return array<string, mixed>
     */
    public function buildSampleViewData(Event $event): array
    {
        $event->loadMissing(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac']);
        $organizer = $this->resolveOrganizerAndSigners($event);

        $pac = $this->resolveOrganizerPac($event);
        $date = $event->event_date ? Carbon::parse($event->event_date) : now();
        $romanMonth = Letter::getRomanMonth((int) $date->format('n'));
        $year = $date->format('Y');

        if ($pac) {
            $rawCode = ! empty($pac->code)
                ? (string) $pac->code
                : 'PAC-'.Str::slug((string) ($pac->kecamatan ?: $pac->name), '');
            $orgCode = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $rawCode) ?: 'PAC-ISNU');
        } else {
            $orgCode = 'PC-ISNU-SBY';
        }

        $samplePresence = new EventPresence([
            'name' => 'Nama Peserta Contoh, S.Pd., M.Pd.',
            'institution_or_pac' => $organizer['organizer_short'] ?? 'PC ISNU Kota Surabaya',
            'certificate_number' => "001/SERT/{$orgCode}/{$romanMonth}/{$year}",
            'certificate_token' => 'contoh-verifikasi-sertifikat',
            'certificate_issued_at' => now(),
            'attended_at' => $date,
        ]);
        $samplePresence->setRelation('event', $event);

        $logoDataUri = $this->publicFileToDataUri(public_path('images/logo_isnu.png'));
        $backgroundDataUri = $this->resolveCertificateBackgroundDataUri();
        $verificationUrl = route('event.certificate.verify', $samplePresence->certificate_token);
        $qrDataUri = $this->generateQrDataUri($verificationUrl);

        return array_merge($organizer, [
            'event' => $event,
            'presence' => $samplePresence,
            'formattedEventDate' => $this->formatIndonesianDate($event->event_date),
            'logoDataUri' => $logoDataUri,
            'backgroundDataUri' => $backgroundDataUri,
            'qrDataUri' => $qrDataUri,
            'verificationUrl' => $verificationUrl,
            'isPreview' => true,
        ]);
    }

    /**
     * Generate file PDF contoh sertifikat untuk preview (A4 Landscape, tanpa menulis ke database).
     */
    public function generateSamplePdf(Event $event): DomPdfInstance
    {
        $data = $this->buildSampleViewData($event);

        return Pdf::loadView('pdf.event_certificate', $data)
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Serif',
            ]);
    }

    /**
     * Generate file PDF sertifikat (A4 Landscape).
     */
    public function generatePdf(EventPresence $presence): DomPdfInstance
    {
        $data = $this->buildViewData($presence);

        return Pdf::loadView('pdf.event_certificate', $data)
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Serif',
            ]);
    }

    /**
     * Nama file PDF yang ramah untuk diunduh.
     */
    public function buildDownloadFilename(EventPresence $presence): string
    {
        $participantSlug = Str::slug((string) $presence->name) ?: 'peserta';
        $eventSlug = Str::slug(Str::limit((string) ($presence->event?->title ?? 'kegiatan'), 45, '')) ?: 'kegiatan';

        return "Sertifikat-{$participantSlug}-{$eventSlug}.pdf";
    }

    protected function generateUniqueToken(): string
    {
        do {
            $token = Str::lower(Str::random(32));
        } while (EventPresence::where('certificate_token', $token)->exists());

        return $token;
    }

    protected function resolvePcStampDataUri(?string $secretaryStampPath): ?string
    {
        if (Storage::disk('public')->exists('stamps/official_stamp.png')) {
            return $this->storageImageToDataUri('stamps/official_stamp.png');
        }

        if ($secretaryStampPath && Storage::disk('public')->exists($secretaryStampPath)) {
            return $this->storageImageToDataUri($secretaryStampPath);
        }

        return $this->publicFileToDataUri(public_path('images/stempel_isnu.png'));
    }

    protected function resolvePacStampDataUri(Pac $pac, ?string $secretaryStampPath): ?string
    {
        $pacStampPath = $pac->resolved_stamp_path;
        if ($pacStampPath && Storage::disk('public')->exists($pacStampPath)) {
            return $this->storageImageToDataUri($pacStampPath);
        }

        if ($secretaryStampPath && Storage::disk('public')->exists($secretaryStampPath)) {
            return $this->storageImageToDataUri($secretaryStampPath);
        }

        return $this->resolvePcStampDataUri(null);
    }

    /**
     * Resolusi gambar TTD Ketua/Sekretaris dari akun User, profil Member, maupun surat resmi terakhir.
     */
    protected function resolveOfficerSignatureDataUri(?Position $position, string $role, ?Pac $pac = null): ?string
    {
        $candidates = array_filter([
            $position?->member?->user?->signature_path,
            $position?->member?->signature_path,
        ]);

        foreach ($candidates as $path) {
            $dataUri = $this->storageImageToDataUri($path);
            if ($dataUri !== null) {
                return $dataUri;
            }
        }

        // Fallback ke TTD resmi yang pernah digunakan pada surat terakhir di tingkat penyelenggara yang sama
        $column = $role === 'chairman' ? 'chairman_signature_path' : 'secretary_signature_path';
        $letterQuery = Letter::query()->whereNotNull($column)->where($column, '!=', '');
        if ($pac) {
            $letterQuery->where('pac_id', $pac->id);
        } else {
            $letterQuery->whereNull('pac_id');
        }

        $letterSigPath = $letterQuery->latest('id')->value($column);
        if (is_string($letterSigPath) && $letterSigPath !== '') {
            $dataUri = $this->storageImageToDataUri($letterSigPath);
            if ($dataUri !== null) {
                return $dataUri;
            }
        }

        return null;
    }

    protected function storageImageToDataUri(?string $relativePath): ?string
    {
        if (! $relativePath) {
            return null;
        }

        $normalized = ltrim((string) preg_replace('#^/?storage/#', '', trim($relativePath)), '/');
        if ($normalized === '') {
            return null;
        }

        try {
            $bytes = null;
            if (Storage::disk('public')->exists($normalized)) {
                $bytes = Storage::disk('public')->get($normalized);
            } elseif (file_exists(public_path('storage/'.$normalized))) {
                $bytes = file_get_contents(public_path('storage/'.$normalized));
            } elseif (file_exists(storage_path('app/public/'.$normalized))) {
                $bytes = file_get_contents(storage_path('app/public/'.$normalized));
            }

            if (! is_string($bytes) || $bytes === '') {
                return null;
            }

            return $this->bytesToDompdfDataUri($normalized, $bytes);
        } catch (\Throwable $e) {
            Log::warning('Failed reading storage image for certificate: '.$e->getMessage());

            return null;
        }
    }

    protected function publicFileToDataUri(string $absolutePath): ?string
    {
        if (! file_exists($absolutePath)) {
            return null;
        }

        try {
            $bytes = file_get_contents($absolutePath);
            if ($bytes === false || $bytes === '') {
                return null;
            }

            return $this->bytesToDompdfDataUri($absolutePath, $bytes);
        } catch (\Throwable $e) {
            Log::warning('Failed reading public file for certificate: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Konversi bytes gambar menjadi data URI yang kompatibel dengan DomPDF (termasuk konversi WebP ke PNG).
     */
    protected function bytesToDompdfDataUri(string $path, string $bytes): string
    {
        $mime = $this->detectImageMime($path, $bytes);

        if ($mime === 'image/webp' && function_exists('imagecreatefromstring') && function_exists('imagepng')) {
            $img = @imagecreatefromstring($bytes);
            if ($img !== false) {
                imagesavealpha($img, true);
                ob_start();
                imagepng($img);
                $pngBytes = ob_get_clean();
                imagedestroy($img);
                if (is_string($pngBytes) && $pngBytes !== '') {
                    return 'data:image/png;base64,'.base64_encode($pngBytes);
                }
            }
        }

        return "data:{$mime};base64,".base64_encode($bytes);
    }

    protected function detectImageMime(string $path, string $bytes): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detected = @finfo_buffer($finfo, $bytes);
                @finfo_close($finfo);
                if (is_string($detected) && str_starts_with($detected, 'image/')) {
                    return $detected;
                }
            }
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/png',
        };
    }

    protected function resolveCertificateBackgroundDataUri(): string
    {
        $customBg = $this->publicFileToDataUri(public_path('images/certificate_bg.png'));
        if ($customBg) {
            return $customBg;
        }

        // Bangun pola dekoratif berlian halus di sisi kiri & kanan agar latar tidak kosong
        $sideDiamonds = '';
        $yPositions = [180, 236, 292, 348, 404, 460, 516, 572];
        foreach ([34, 62, 1038, 1066] as $x) {
            foreach ($yPositions as $idx => $y) {
                $offsetY = ($x === 62 || $x === 1038) ? $y + 28 : $y;
                if ($offsetY > 600) {
                    continue;
                }
                $r = 4.5;
                $pts = sprintf(
                    '%.1f,%.1f %.1f,%.1f %.1f,%.1f %.1f,%.1f',
                    $x,
                    $offsetY - $r,
                    $x + $r,
                    $offsetY,
                    $x,
                    $offsetY + $r,
                    $x - $r,
                    $offsetY
                );
                $fill = ($idx % 2 === 0) ? '#006837' : '#c5a059';
                $sideDiamonds .= '<polygon points="'.$pts.'" fill="'.$fill.'" fill-opacity="0.11"/>';
            }
        }

        // Garis ornamen radial halus mengelilingi medali tengah
        $radialLines = '';
        for ($deg = 0; $deg < 360; $deg += 15) {
            $rad = deg2rad($deg);
            $x1 = 550 + cos($rad) * 165;
            $y1 = 376 + sin($rad) * 165;
            $x2 = 550 + cos($rad) * 234;
            $y2 = 376 + sin($rad) * 234;
            $radialLines .= sprintf(
                '<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="#c5a059" stroke-width="1" stroke-opacity="0.16"/>',
                $x1,
                $y1,
                $x2,
                $y2
            );
        }

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="1100" height="752" viewBox="0 0 1100 752">
    <!-- Latar krem gading lembut -->
    <rect x="0" y="0" width="1100" height="752" fill="#fcfaf2"/>

    <!-- Garis bingkai halus bagian dalam -->
    <rect x="14" y="14" width="1072" height="724" fill="none" stroke="#006837" stroke-width="1" stroke-opacity="0.14"/>
    <rect x="20" y="20" width="1060" height="712" fill="none" stroke="#c5a059" stroke-width="0.8" stroke-opacity="0.22"/>

    <!-- Ornamen pita melengkung sudut kiri atas -->
    <path d="M 0,0 L 340,0 C 235,34 150,95 92,190 C 56,248 28,285 0,315 Z" fill="#006837" fill-opacity="0.08"/>
    <path d="M 0,0 L 250,0 C 170,28 105,78 58,155 C 32,196 15,222 0,242 Z" fill="#006837" fill-opacity="0.10"/>
    <path d="M 0,190 C 65,120 148,58 275,0 L 305,0 C 175,62 90,128 0,218 Z" fill="#c5a059" fill-opacity="0.26"/>

    <!-- Ornamen pita melengkung sudut kanan atas -->
    <path d="M 1100,0 L 760,0 C 865,34 950,95 1008,190 C 1044,248 1072,285 1100,315 Z" fill="#006837" fill-opacity="0.08"/>
    <path d="M 1100,0 L 850,0 C 930,28 995,78 1042,155 C 1068,196 1085,222 1100,242 Z" fill="#006837" fill-opacity="0.10"/>
    <path d="M 1100,190 C 1035,120 952,58 825,0 L 795,0 C 925,62 1010,128 1100,218 Z" fill="#c5a059" fill-opacity="0.26"/>

    <!-- Ornamen pita melengkung sudut kanan bawah -->
    <path d="M 1100,752 L 760,752 C 865,718 950,657 1008,562 C 1044,504 1072,467 1100,437 Z" fill="#006837" fill-opacity="0.08"/>
    <path d="M 1100,752 L 850,752 C 930,724 995,674 1042,597 C 1068,556 1085,530 1100,510 Z" fill="#006837" fill-opacity="0.10"/>
    <path d="M 1100,562 C 1035,632 952,694 825,752 L 795,752 C 925,690 1010,624 1100,534 Z" fill="#c5a059" fill-opacity="0.26"/>

    <!-- Ornamen ringan sudut kiri bawah (tetap menjaga kejelasan QR code) -->
    <path d="M 0,752 L 260,752 C 185,728 120,690 66,625 C 36,590 18,566 0,548 Z" fill="#006837" fill-opacity="0.05"/>
    <path d="M 0,655 C 58,698 125,728 215,752 L 190,752 C 108,730 48,700 0,668 Z" fill="#c5a059" fill-opacity="0.20"/>

    <!-- Medali geometris islami (Rub el Hizb) halus di tengah -->
    <circle cx="550" cy="376" r="244" fill="#006837" fill-opacity="0.022" stroke="#c5a059" stroke-width="1.2" stroke-opacity="0.22"/>
    <circle cx="550" cy="376" r="234" fill="none" stroke="#006837" stroke-width="1" stroke-opacity="0.12"/>
    {$radialLines}
    <polygon points="408,234 692,234 692,518 408,518" fill="#006837" fill-opacity="0.022" stroke="#006837" stroke-width="1.2" stroke-opacity="0.10"/>
    <polygon points="550,175 751,376 550,577 349,376" fill="#c5a059" fill-opacity="0.03" stroke="#c5a059" stroke-width="1.2" stroke-opacity="0.18"/>
    <circle cx="550" cy="376" r="162" fill="#fcfaf2" fill-opacity="0.55" stroke="#c5a059" stroke-width="1" stroke-opacity="0.20"/>

    <!-- Motif berlian sisi kiri & kanan -->
    {$sideDiamonds}
</svg>
SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    protected function generateQrDataUri(string $url): ?string
    {
        try {
            /** @var LetterService $letterService */
            $letterService = app(LetterService::class);
            $png = $letterService->generateQrPng($url);
            if (! empty($png)) {
                return 'data:image/png;base64,'.base64_encode($png);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed generating certificate verification QR: '.$e->getMessage());
        }

        return null;
    }
}
