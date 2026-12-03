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
                'chairman_name' => $chairPosition?->member?->full_name ?? '....................................',
                'secretary_name' => $secPosition?->member?->full_name ?? '....................................',
                'chairman_signature_data_uri' => $this->storageImageToDataUri($chairPosition?->member?->user?->signature_path),
                'secretary_signature_data_uri' => $this->storageImageToDataUri($secPosition?->member?->user?->signature_path),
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
            'chairman_name' => $chairPosition?->member?->full_name ?? '....................................',
            'secretary_name' => $secPosition?->member?->full_name ?? '....................................',
            'chairman_signature_data_uri' => $this->storageImageToDataUri($chairPosition?->member?->user?->signature_path),
            'secretary_signature_data_uri' => $this->storageImageToDataUri($secPosition?->member?->user?->signature_path),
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
        $verificationUrl = route('event.certificate.verify', $presence->certificate_token);
        $qrDataUri = $this->generateQrDataUri($verificationUrl);

        return array_merge($organizer, [
            'event' => $event,
            'presence' => $presence,
            'formattedEventDate' => $this->formatIndonesianDate($event->event_date),
            'logoDataUri' => $logoDataUri,
            'qrDataUri' => $qrDataUri,
            'verificationUrl' => $verificationUrl,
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

    protected function storageImageToDataUri(?string $relativePath): ?string
    {
        if (! $relativePath || ! Storage::disk('public')->exists($relativePath)) {
            return null;
        }

        try {
            $bytes = Storage::disk('public')->get($relativePath);
            if ($bytes === '' || $bytes === null) {
                return null;
            }
            $mime = $this->detectImageMime($relativePath, $bytes);

            return "data:{$mime};base64,".base64_encode($bytes);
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
            $mime = $this->detectImageMime($absolutePath, $bytes);

            return "data:{$mime};base64,".base64_encode($bytes);
        } catch (\Throwable $e) {
            Log::warning('Failed reading public file for certificate: '.$e->getMessage());

            return null;
        }
    }

    protected function detectImageMime(string $path, string $bytes): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/png',
        };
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
