<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventPresence;
use App\Models\EventRsvp;
use App\Models\Member;
use App\Models\Pac;
use App\Models\User;
use App\Services\EventCertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EventPresenceController extends Controller
{
    /**
     * Resolve member record and default institution/PAC label for the authenticated user.
     *
     * @return array{0: ?Member, 1: string}
     */
    protected function resolveAuthenticatedMemberContext(?User $user): array
    {
        $member = null;
        $defaultInstitution = '';

        if (! $user) {
            return [$member, $defaultInstitution];
        }

        $member = Member::where('user_id', $user->id)
            ->with(['pac', 'mwc', 'activePosition.pac', 'activePosition.section'])
            ->first();

        if ($member) {
            $pos = $member->activePosition;
            if ($pos) {
                if (in_array($pos->level, ['PC ISNU', 'Kota', 'PC'])) {
                    $defaultInstitution = 'PC ISNU Kota Surabaya';
                    if ($pos->section) {
                        $defaultInstitution .= ' - '.$pos->section->name;
                    }
                } elseif (in_array($pos->level, ['PAC ISNU', 'PAC'])) {
                    $pacName = $pos->pac ? $pos->pac->name : ($member->pac ? $member->pac->name : $member->kecamatan);
                    $defaultInstitution = 'PAC ISNU '.$pacName;
                    if ($pos->section) {
                        $defaultInstitution .= ' - '.$pos->section->name;
                    }
                } else {
                    $defaultInstitution = 'PC ISNU Kota Surabaya';
                }
            } else {
                if ($member->pac) {
                    $defaultInstitution = 'PAC ISNU '.$member->pac->name;
                } elseif ($member->kecamatan) {
                    $pac = Pac::where('kecamatan', 'like', "%{$member->kecamatan}%")
                        ->orWhere('name', 'like', "%{$member->kecamatan}%")
                        ->first();
                    $defaultInstitution = 'PAC ISNU '.($pac ? $pac->name : ucfirst(strtolower($member->kecamatan)));
                } elseif ($member->mwc) {
                    $defaultInstitution = 'MWC NU '.$member->mwc->name;
                } else {
                    $defaultInstitution = 'PC ISNU Kota Surabaya';
                }
            }
        } else {
            $defaultInstitution = 'PC ISNU Kota Surabaya';
        }

        return [$member, $defaultInstitution];
    }

    public function showPresenceForm($code)
    {
        $event = Event::where('unique_code', $code)->firstOrFail();

        $status = $event->presenceStatus();
        $message = $event->presence_message;

        $user = Auth::user();
        [$member, $defaultInstitution] = $this->resolveAuthenticatedMemberContext($user);

        $existingPresence = null;
        if ($user) {
            $existingPresence = EventPresence::where('event_id', $event->id)
                ->where(function ($q) use ($user, $member) {
                    if ($member) {
                        $q->where('member_id', $member->id)
                            ->orWhere('user_id', $user->id);
                    } else {
                        $q->where('user_id', $user->id);
                    }
                })
                ->first();
        }

        $alreadyAttended = $existingPresence !== null;

        $certificatePresence = $existingPresence;
        if (! $certificatePresence && session('certificate_token')) {
            $certificatePresence = EventPresence::where('event_id', $event->id)
                ->where('certificate_token', session('certificate_token'))
                ->first();
        }

        // Lookup sertifikat untuk peserta tamu setelah acara selesai (via No. HP / Nomor Sertifikat)
        $lookupQuery = trim((string) request()->query('lookup', ''));
        $lookupNotFound = false;
        if (! $certificatePresence && $lookupQuery !== '' && $event->isCertificateDownloadable()) {
            $certificatePresence = EventPresence::where('event_id', $event->id)
                ->where(function ($q) use ($lookupQuery) {
                    $q->where('phone', $lookupQuery)
                        ->orWhere('certificate_number', $lookupQuery)
                        ->orWhere('nik_or_member_number', $lookupQuery);
                })
                ->first();
            $lookupNotFound = $certificatePresence === null;
        }

        if ($certificatePresence && $event->certificate_enabled && (empty($certificatePresence->certificate_number) || empty($certificatePresence->certificate_token))) {
            $certificatePresence = app(EventCertificateService::class)->issueCertificate($certificatePresence);
        }

        return view('events.presence', compact(
            'event',
            'status',
            'message',
            'user',
            'member',
            'alreadyAttended',
            'defaultInstitution',
            'certificatePresence',
            'lookupQuery',
            'lookupNotFound'
        ));
    }

    public function submitPresence(Request $request, $code)
    {
        $event = Event::where('unique_code', $code)->firstOrFail();

        // 1. Verify Active Presence Duration
        if (! $event->isPresenceActive()) {
            return back()->with('error', $event->presence_message);
        }

        $user = Auth::user();
        $member = $user ? $user->member : null;

        // 2. Validate Input
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nik_or_member_number' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'institution_or_pac' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        // 3. Prevent Double Submissions
        $existingPresence = null;
        if ($member) {
            $existingPresence = EventPresence::where('event_id', $event->id)->where('member_id', $member->id)->first();
        } elseif ($user) {
            $existingPresence = EventPresence::where('event_id', $event->id)->where('user_id', $user->id)->first();
        } elseif (! empty($validated['phone']) || ! empty($validated['nik_or_member_number'])) {
            $existingPresence = EventPresence::where('event_id', $event->id)
                ->where(function ($q) use ($validated) {
                    if (! empty($validated['phone'])) {
                        $q->where('phone', $validated['phone']);
                    }
                    if (! empty($validated['nik_or_member_number'])) {
                        $q->orWhere('nik_or_member_number', $validated['nik_or_member_number']);
                    }
                })
                ->first();
        }

        if ($existingPresence) {
            if ($event->certificate_enabled) {
                $existingPresence = app(EventCertificateService::class)->issueCertificate($existingPresence);
            }

            $msg = ($member || $user)
                ? 'Anda sudah melakukan presensi untuk kegiatan ini sebelumnya.'
                : 'Presensi dengan nomor HP / Anggota tersebut sudah tercatat sebelumnya.';

            return redirect()->route('event.presence.show', $code)
                ->with('info', $msg)
                ->with('certificate_token', $existingPresence->certificate_token);
        }

        // 4. Create Presence Record
        $presence = EventPresence::create([
            'event_id' => $event->id,
            'member_id' => $member?->id,
            'user_id' => $user?->id,
            'name' => $validated['name'],
            'nik_or_member_number' => $validated['nik_or_member_number'] ?? $member?->member_number,
            'phone' => $validated['phone'] ?? $member?->phone ?? $user?->phone,
            'institution_or_pac' => $validated['institution_or_pac'] ?? $member?->pac?->name ?? $member?->mwc?->name ?? 'ISNU Kota Surabaya',
            'notes' => $validated['notes'] ?? null,
            'attended_at' => now(),
            'ip_address' => $request->ip(),
        ]);

        if ($event->certificate_enabled) {
            $presence = app(EventCertificateService::class)->issueCertificate($presence);
        }

        return redirect()->route('event.presence.show', $code)
            ->with('success', 'Presensi kehadiran Anda telah berhasil disimpan!')
            ->with('certificate_token', $presence->certificate_token);
    }

    public function downloadCertificate(string $token, EventCertificateService $certificateService)
    {
        $presence = EventPresence::with('event')->where('certificate_token', $token)->firstOrFail();

        if (! $presence->event || ! $presence->event->certificate_enabled) {
            abort(404, 'Sertifikat tidak tersedia untuk kegiatan ini.');
        }

        if (! $presence->event->isCertificateDownloadable()) {
            abort(403, $presence->event->certificate_unavailable_message);
        }

        $pdf = $certificateService->generatePdf($presence);

        return $pdf->download($certificateService->buildDownloadFilename($presence));
    }

    public function verifyCertificate(string $token, EventCertificateService $certificateService)
    {
        $presence = EventPresence::with('event')->where('certificate_token', $token)->firstOrFail();

        if (! $presence->event) {
            abort(404);
        }

        $data = $certificateService->buildViewData($presence);

        return view('events.certificate_verify', $data);
    }

    public function showRsvpForm(string $code)
    {
        $event = Event::where('unique_code', $code)->firstOrFail();

        $rsvpStatus = $event->rsvpStatus();
        $rsvpMessage = $event->rsvp_message;

        $user = Auth::user();
        [$member, $defaultInstitution] = $this->resolveAuthenticatedMemberContext($user);

        $existingRsvp = null;
        if ($user) {
            $existingRsvp = EventRsvp::where('event_id', $event->id)
                ->where(function ($q) use ($user, $member) {
                    if ($member) {
                        $q->where('member_id', $member->id)
                            ->orWhere('user_id', $user->id);
                    } else {
                        $q->where('user_id', $user->id);
                    }
                })
                ->first();
        }

        $attendingCount = $event->attendingRsvps()->count();

        return view('events.rsvp', compact(
            'event',
            'rsvpStatus',
            'rsvpMessage',
            'user',
            'member',
            'existingRsvp',
            'defaultInstitution',
            'attendingCount'
        ));
    }

    public function submitRsvp(Request $request, string $code)
    {
        $event = Event::where('unique_code', $code)->firstOrFail();

        if (! $event->isRsvpOpen()) {
            return back()->with('error', $event->rsvp_message);
        }

        $user = Auth::user();
        $member = $user ? $user->member : null;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'attendance_status' => 'required|in:hadir,ragu,tidak_hadir',
            'nik_or_member_number' => 'nullable|string|max:100',
            'phone' => 'required|string|max:30',
            'institution_or_pac' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'attendance_status.required' => 'Pilihan konfirmasi kehadiran wajib dipilih.',
            'attendance_status.in' => 'Status konfirmasi kehadiran tidak valid.',
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'institution_or_pac.required' => 'Asal utusan / PAC ISNU / instansi wajib diisi.',
        ]);

        $existing = null;
        if ($member) {
            $existing = EventRsvp::where('event_id', $event->id)
                ->where(function ($q) use ($member, $user) {
                    $q->where('member_id', $member->id)
                        ->orWhere('user_id', $user->id);
                })
                ->first();
        } elseif ($user) {
            $existing = EventRsvp::where('event_id', $event->id)
                ->where('user_id', $user->id)
                ->first();
        } else {
            $existing = EventRsvp::where('event_id', $event->id)
                ->where(function ($q) use ($validated) {
                    $q->where('phone', $validated['phone']);
                    if (! empty($validated['nik_or_member_number'])) {
                        $q->orWhere('nik_or_member_number', $validated['nik_or_member_number']);
                    }
                })
                ->first();
        }

        $payload = [
            'member_id' => $member?->id,
            'user_id' => $user?->id,
            'name' => $validated['name'],
            'nik_or_member_number' => $validated['nik_or_member_number'] ?? $member?->member_number,
            'phone' => $validated['phone'] ?? $member?->phone ?? $user?->phone,
            'institution_or_pac' => $validated['institution_or_pac'],
            'attendance_status' => $validated['attendance_status'],
            'notes' => $validated['notes'] ?? null,
            'confirmed_at' => now(),
            'ip_address' => $request->ip(),
        ];

        if ($existing) {
            $existing->update($payload);

            return redirect()->route('event.rsvp.show', $code)
                ->with('success', 'Konfirmasi kehadiran Anda berhasil diperbarui menjadi: '.$existing->status_label.'.');
        }

        $rsvp = EventRsvp::create(array_merge(['event_id' => $event->id], $payload));

        return redirect()->route('event.rsvp.show', $code)
            ->with('success', 'Konfirmasi kehadiran Anda ('.$rsvp->status_label.') telah berhasil disimpan! Terima kasih.');
    }

    /**
     * Halaman publik ringkasan kegiatan yang sudah terlaksana (untuk dibagikan ke publik).
     */
    public function showPublicReport(string $code, EventCertificateService $certificateService)
    {
        $event = Event::with(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac'])
            ->withCount(['presences', 'attendingRsvps'])
            ->where('unique_code', $code)
            ->firstOrFail();

        if ($event->status !== 'completed') {
            abort(404, 'Halaman publik kegiatan hanya tersedia untuk kegiatan yang sudah terlaksana.');
        }

        $organizerPac = $certificateService->resolveOrganizerPac($event);
        $organizerName = $organizerPac
            ? $organizerPac->display_name.' Kota Surabaya'
            : 'PC ISNU Kota Surabaya';

        $photos = is_array($event->documentation_photos)
            ? array_values(array_filter($event->documentation_photos))
            : [];

        $mediaLinks = is_array($event->media_links)
            ? array_values(array_filter($event->media_links, fn ($item) => is_array($item) && ! empty($item['url'])))
            : [];

        return view('events.public_report', [
            'event' => $event,
            'organizerName' => $organizerName,
            'participantCount' => (int) $event->presences_count,
            'photos' => $photos,
            'mediaLinks' => $mediaLinks,
            'formattedEventDate' => $certificateService->formatIndonesianDate($event->event_date),
        ]);
    }
}
