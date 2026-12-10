<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventPresence;
use App\Models\EventRsvp;
use App\Models\Member;
use App\Models\Pac;
use App\Models\Program;
use App\Models\Section;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\EventCertificateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EventController extends Controller
{
    /**
     * Mengambil daftar Seksi dan Pokja (beserta program aktifnya) yang boleh dipilih user pada form Tambah/Edit Kegiatan:
     * - Admin Sistem: semua Seksi & Pokja.
     * - Pengurus PC: hanya Seksi PC ISNU + Pokja PC ISNU (sesuai lingkup jabatan).
     * - Pengurus PAC: hanya Seksi PAC-nya + Pokja PAC-nya (sesuai lingkup jabatan).
     *
     * @return array{0: Collection<int, Section>, 1: Collection<int, Workgroup>}
     */
    protected function resolveFormOwners(User $user): array
    {
        $activeProgramsRelation = ['programs' => fn ($q) => $q->where('is_active', true)->orderBy('name'), 'pac'];

        if ($user->isSuperAdmin() || $user->isAdminKota() || $user->role === 'admin') {
            return [
                Section::with($activeProgramsRelation)->orderBy('level')->orderBy('name')->get(),
                Workgroup::with($activeProgramsRelation)->where('is_active', true)->orderBy('level')->orderBy('name')->get(),
            ];
        }

        if ($user->isOfficerPac()) {
            $pacId = $user->getManagedPacId();
            if (! $pacId) {
                return [collect(), collect()];
            }

            if ($user->isKetuaOrSekretarisPac()) {
                return [
                    Section::with($activeProgramsRelation)
                        ->where('level', 'PAC ISNU')
                        ->where('pac_id', $pacId)
                        ->orderBy('name')
                        ->get(),
                    Workgroup::with($activeProgramsRelation)
                        ->where('level', 'PAC ISNU')
                        ->where('pac_id', $pacId)
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->get(),
                ];
            }

            if ($user->isSectionOfficer()) {
                $mySectionId = $user->getOfficerSectionId();
                $memberId = $user->member?->id;

                $sections = $mySectionId
                    ? Section::with($activeProgramsRelation)->where('id', $mySectionId)->where('pac_id', $pacId)->get()
                    : collect();

                $workgroups = $memberId
                    ? Workgroup::with($activeProgramsRelation)
                        ->where('level', 'PAC ISNU')
                        ->where('pac_id', $pacId)
                        ->where('is_active', true)
                        ->whereHas('members', fn ($q) => $q->where('members.id', $memberId))
                        ->orderBy('name')
                        ->get()
                    : collect();

                return [$sections, $workgroups];
            }

            return [collect(), collect()];
        }

        if ($user->isKetuaOrSekretarisPc()) {
            return [
                Section::with($activeProgramsRelation)
                    ->where('level', 'PC ISNU')
                    ->orderBy('name')
                    ->get(),
                Workgroup::with($activeProgramsRelation)
                    ->where('level', 'PC ISNU')
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(),
            ];
        }

        if ($user->isSectionOfficer()) {
            $mySectionId = $user->getOfficerSectionId();
            $memberId = $user->member?->id;

            $sections = $mySectionId
                ? Section::with($activeProgramsRelation)->where('id', $mySectionId)->where('level', 'PC ISNU')->get()
                : collect();

            $workgroups = $memberId
                ? Workgroup::with($activeProgramsRelation)
                    ->where('level', 'PC ISNU')
                    ->where('is_active', true)
                    ->whereHas('members', fn ($q) => $q->where('members.id', $memberId))
                    ->orderBy('name')
                    ->get()
                : collect();

            return [$sections, $workgroups];
        }

        return [collect(), collect()];
    }

    /**
     * Memetakan input `owner_key` (`section:{id}` atau `workgroup:{id}`) ke `section_id` dan `workgroup_id`.
     */
    protected function normalizeOwnerInput(Request $request): void
    {
        if (! $request->has('owner_key')) {
            return;
        }

        $ownerKey = trim((string) $request->input('owner_key'));
        if ($ownerKey === '') {
            $request->merge([
                'section_id' => null,
                'workgroup_id' => null,
            ]);
        } elseif (str_starts_with($ownerKey, 'section:')) {
            $request->merge([
                'section_id' => (int) substr($ownerKey, strlen('section:')),
                'workgroup_id' => null,
            ]);
        } elseif (str_starts_with($ownerKey, 'workgroup:')) {
            $request->merge([
                'section_id' => null,
                'workgroup_id' => (int) substr($ownerKey, strlen('workgroup:')),
            ]);
        }
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $isPacScoped = $user->isOfficerPac() && ! ($user->isSuperAdmin() || $user->isAdminKota() || $user->role === 'admin');
        $managedPacId = $isPacScoped ? $user->getManagedPacId() : null;

        $query = Event::with(['section.pac', 'workgroup.pac', 'program'])->withCount(['presences', 'attendingRsvps']);

        if ($isPacScoped) {
            $query->where(function ($q) use ($managedPacId) {
                $q->whereHas('section', fn ($sq) => $sq->where('pac_id', $managedPacId))
                    ->orWhereHas('workgroup', fn ($wq) => $wq->where('pac_id', $managedPacId));
            });
        } else {
            if ($request->filled('owner_key')) {
                $ownerKey = trim((string) $request->owner_key);
                if (str_starts_with($ownerKey, 'section:')) {
                    $query->where('section_id', (int) substr($ownerKey, strlen('section:')));
                } elseif (str_starts_with($ownerKey, 'workgroup:')) {
                    $query->where('workgroup_id', (int) substr($ownerKey, strlen('workgroup:')));
                }
            } elseif ($request->filled('section_id')) {
                $query->where('section_id', $request->section_id);
            } elseif ($request->filled('workgroup_id')) {
                $query->where('workgroup_id', $request->workgroup_id);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('program_id')) {
            $query->where('program_id', $request->program_id);
        }

        if ($request->filled('method')) {
            $query->where('method', $request->method);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $events = $query->latest('event_date')->paginate(10)->withQueryString();
        $sections = $isPacScoped
            ? Section::with(['programs' => fn ($q) => $q->where('is_active', true)->orderBy('name'), 'pac'])
                ->where('pac_id', $managedPacId)->orderBy('name')->get()
            : Section::with(['programs' => fn ($q) => $q->where('is_active', true)->orderBy('name'), 'pac'])
                ->orderBy('level')->orderBy('name')->get();
        $workgroups = $isPacScoped
            ? Workgroup::with(['programs' => fn ($q) => $q->where('is_active', true)->orderBy('name'), 'pac'])
                ->where('pac_id', $managedPacId)->where('is_active', true)->orderBy('name')->get()
            : Workgroup::with(['programs' => fn ($q) => $q->where('is_active', true)->orderBy('name'), 'pac'])
                ->where('is_active', true)->orderBy('level')->orderBy('name')->get();

        [$formSections, $formWorkgroups] = $this->resolveFormOwners($user);

        if ($request->ajax()) {
            return view('admin.events.partials.event_list', compact('events', 'sections', 'workgroups'));
        }

        return view('admin.events.index', compact('events', 'sections', 'workgroups', 'formSections', 'formWorkgroups'));
    }

    /**
     * Terapkan batasan lingkup kader khusus wilayah PAC bagi akun pengurus/admin PAC.
     */
    protected function applyPacMemberScope($query, ?User $user = null): void
    {
        $user = $user ?? auth()->user();
        if (! $user || ! $user->isScopedToPac()) {
            return;
        }

        $pacId = $user->getManagedPacId();
        $pacKecamatan = $user->getManagedPacKecamatan();

        if (! $pacId) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function ($q) use ($pacId, $pacKecamatan) {
            $q->where('pac_id', $pacId)
                ->orWhereHas('activePosition', function ($p) use ($pacId) {
                    $p->whereIn('level', ['PAC', 'PAC ISNU', 'Kecamatan'])
                        ->where('pac_id', $pacId);
                });

            if ($pacKecamatan) {
                $q->orWhere(function ($sub) use ($pacKecamatan) {
                    $sub->whereNull('pac_id')
                        ->where('kecamatan', 'like', "%{$pacKecamatan}%");
                });
            }
        });
    }

    public function rekapPresensi(Request $request)
    {
        $user = auth()->user();
        $isPacScoped = $user->isScopedToPac();
        $scopedPac = $isPacScoped ? $user->getManagedPac() : null;

        $query = Member::withCount('presences')
            ->with(['pac', 'mwc', 'activePosition.pac', 'activePosition.section', 'presences' => function ($q) {
                $q->with('event')->latest('attended_at');
            }]);

        $this->applyPacMemberScope($query, $user);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('member_number', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $status = strtolower($request->status);
            if ($status === 'anggota' || $status === 'terverifikasi') {
                $query->whereIn('membership_status', ['terverifikasi', 'anggota']);
            } elseif ($status === 'pengurus') {
                $query->where('membership_status', 'pengurus');
            } elseif (str_contains($status, 'calon') || $status === 'menunggu_verifikasi') {
                $query->whereIn('membership_status', ['calon', 'menunggu_verifikasi']);
            } else {
                $query->where('membership_status', $request->status);
            }
        }

        if (! $isPacScoped && $request->filled('pac_id')) {
            $query->where('pac_id', $request->pac_id);
        }

        $sort = $request->get('sort', 'most_active');
        if ($sort === 'most_active') {
            $query->orderByDesc('presences_count')->latest();
        } elseif ($sort === 'least_active') {
            $query->orderBy('presences_count', 'asc')->latest();
        } elseif ($sort === 'name_asc') {
            $query->orderBy('full_name', 'asc');
        } else {
            $query->latest();
        }

        $members = $query->paginate(15)->withQueryString();
        $pacs = $isPacScoped
            ? ($scopedPac ? collect([$scopedPac]) : collect())
            : Pac::orderBy('name')->get();

        $scopedMemberBase = function () use ($user) {
            $q = Member::query();
            $this->applyPacMemberScope($q, $user);

            return $q;
        };

        $totalKaderCount = $scopedMemberBase()->has('presences')->count();
        $totalPresensiCount = $isPacScoped
            ? EventPresence::whereHas('member', fn ($q) => $this->applyPacMemberScope($q, $user))->count()
            : EventPresence::count();
        $topParticipant = $scopedMemberBase()->withCount('presences')->orderByDesc('presences_count')->first();

        if ($request->ajax()) {
            return view('admin.presensi.partials.rekap_list', compact('members'));
        }

        return view('admin.presensi.rekap', compact(
            'members',
            'pacs',
            'totalKaderCount',
            'totalPresensiCount',
            'topParticipant',
            'isPacScoped',
            'scopedPac'
        ));
    }

    public function detailPresensiKader($member_id)
    {
        $member = Member::with([
            'pac',
            'mwc',
            'activePosition.pac',
            'activePosition.section',
            'presences' => function ($q) {
                $q->with('event')->latest('attended_at');
            },
        ])->findOrFail($member_id);

        if (! auth()->user()->canManageMember($member) && ! (auth()->user()->isScopedToPac() && auth()->user()->canViewMember($member))) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki wewenang untuk melihat detail kader di luar wilayah PAC Anda.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'member' => [
                'id' => $member->id,
                'name' => $member->full_name ?? $member->name,
                'nik' => $member->nik ?? $member->member_number,
                'photo_url' => $member->photo_url,
                'membership_status' => ucfirst($member->membership_status ?? 'Anggota'),
                'position_title' => $member->activePosition ? ($member->activePosition->position_title ?? 'Pengurus') : null,
                'pac_name' => $member->pac ? $member->pac->display_name : ($member->activePosition && $member->activePosition->pac ? $member->activePosition->pac->display_name : '-'),
                'total_presences' => $member->presences->count(),
            ],
            'presences' => $member->presences->map(function ($p) {
                return [
                    'id' => $p->id,
                    'event_title' => $p->event->title ?? 'Kegiatan ISNU',
                    'presence_date' => $p->attended_at ? $p->attended_at->format('d/m/Y') : ($p->created_at ? $p->created_at->format('d/m/Y') : '-'),
                    'presence_time' => $p->attended_at ? $p->attended_at->format('H:i').' WIB' : ($p->created_at ? $p->created_at->format('H:i').' WIB' : '-'),
                    'method' => ucfirst($p->event->method ?? 'luring'),
                    'location' => $p->event->location ?? '-',
                    'institution_or_pac' => $p->institution_or_pac,
                    'notes' => $p->notes,
                ];
            }),
        ]);
    }

    public function store(Request $request)
    {
        $this->normalizeOwnerInput($request);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'section_id' => 'nullable|exists:sections,id',
            'workgroup_id' => 'nullable|exists:workgroups,id',
            'program_id' => 'nullable|exists:programs,id',
            'budget' => 'nullable|numeric|min:0',
            'location' => 'required|string|max:255',
            'method' => 'required|in:daring,luring',
            'meeting_link' => 'nullable|required_if:method,daring|url|max:500',
            'event_date' => 'required|date',
            'start_time' => 'required|string|max:10',
            'end_time' => 'required|string|max:10',
            'presence_start_at' => 'required|date',
            'presence_end_at' => 'required|date|after_or_equal:presence_start_at',
            'rsvp_enabled' => 'nullable|boolean',
            'rsvp_deadline_at' => 'nullable|date',
            'certificate_enabled' => 'nullable|boolean',
            'status' => 'required|in:planned,completed,cancelled',
        ]);

        $validated['rsvp_enabled'] = $request->has('rsvp_enabled') ? $request->boolean('rsvp_enabled') : true;
        $validated['certificate_enabled'] = $request->has('certificate_enabled') ? $request->boolean('certificate_enabled') : true;

        if (! empty($validated['program_id']) && empty($validated['section_id']) && empty($validated['workgroup_id'])) {
            $prog = Program::find($validated['program_id']);
            $validated['section_id'] = $prog?->section_id;
            $validated['workgroup_id'] = $prog?->workgroup_id;
        }

        if (! empty($validated['workgroup_id'])) {
            $validated['section_id'] = null;
            $authorized = auth()->user()->canManageWorkgroupProgramOrEvent((int) $validated['workgroup_id']);
        } else {
            $validated['workgroup_id'] = null;
            $sectionId = ! empty($validated['section_id']) ? (int) $validated['section_id'] : null;
            $authorized = auth()->user()->canManageSectionProgramOrEvent($sectionId);
        }

        if (! $authorized) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menambahkan kegiatan pada seksi / pokja ini.',
                ], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk menambahkan kegiatan pada seksi / pokja ini.');
        }

        $validated['unique_code'] = 'evt-'.Str::slug(substr($validated['title'], 0, 30)).'-'.Str::random(6);
        $validated['created_by'] = auth()->id();

        $event = Event::create($validated);

        AuditLog::record(auth()->id(), 'Tambah Kegiatan', "Menambahkan Kegiatan: {$event->title}");

        $rsvpUrl = $event->rsvp_enabled ? route('event.rsvp.show', $event->unique_code) : null;
        $presenceUrl = route('event.presence.show', $event->unique_code);
        $successMessage = $event->rsvp_enabled
            ? "Kegiatan '{$event->title}' berhasil dibuat. Link konfirmasi kehadiran & link presensi siap dibagikan."
            : "Kegiatan '{$event->title}' berhasil dibuat. Link presensi siap diakses.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'event_title' => $event->title,
                'rsvp_enabled' => (bool) $event->rsvp_enabled,
                'rsvp_url' => $rsvpUrl,
                'presence_url' => $presenceUrl,
                'event_show_url' => route('admin.events.show', $event->id),
            ]);
        }

        return back()->with('success', $successMessage);
    }

    protected function ensureCanViewEvent(Event $event, User $user, string $message = 'Anda hanya dapat melihat kegiatan di wilayah PAC Anda.'): void
    {
        $isPacScoped = $user->isOfficerPac() && ! ($user->isSuperAdmin() || $user->isAdminKota() || $user->role === 'admin');
        if ($isPacScoped) {
            $pacId = (int) $user->getManagedPacId();
            $eventPacId = $event->section?->pac_id
                ?? $event->workgroup?->pac_id
                ?? $event->program?->section?->pac_id
                ?? $event->program?->workgroup?->pac_id;
            if ($eventPacId !== null && (int) $eventPacId !== $pacId) {
                abort(403, $message);
            }
        }
    }

    /**
     * Memvalidasi parameter kolom & arah pengurutan terhadap daftar kolom yang diizinkan.
     *
     * @param  array<int, string>  $allowedColumns
     * @return array{0: string, 1: string}
     */
    protected function resolveSort(
        Request $request,
        string $sortParam,
        string $dirParam,
        array $allowedColumns,
        string $defaultSort,
        string $defaultDir = 'desc'
    ): array {
        $sort = trim((string) $request->query($sortParam, $defaultSort));
        if (! in_array($sort, $allowedColumns, true)) {
            $sort = $defaultSort;
        }

        $dir = strtolower(trim((string) $request->query($dirParam, $defaultDir)));
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = $defaultDir;
        }

        return [$sort, $dir];
    }

    protected function buildRsvpsQuery(Event $event, string $search, string $sort, string $dir)
    {
        $query = $event->rsvps()->with(['member', 'user']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query->orderBy($sort, $dir)->orderBy('id', $dir);
    }

    protected function buildPresencesQuery(Event $event, string $search, string $sort, string $dir)
    {
        $query = $event->presences()->with(['member', 'user']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query->orderBy($sort, $dir)->orderBy('id', $dir);
    }

    protected function normalizePhoneForMatch(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    /**
     * Membangun peta pencocokan cepat peserta yang sudah ada pada tabel event_presences.
     *
     * @return array{member_ids: array<int, true>, user_ids: array<int, true>, phones: array<string, true>, niks: array<string, true>, names: array<string, true>}
     */
    protected function buildPresenceLookupSets(Event $event): array
    {
        $lookup = [
            'member_ids' => [],
            'user_ids' => [],
            'phones' => [],
            'niks' => [],
            'names' => [],
        ];

        $existing = $event->presences()
            ->select(['member_id', 'user_id', 'phone', 'nik_or_member_number', 'name'])
            ->get();

        foreach ($existing as $presence) {
            $this->addPresenceToLookupSets($presence, $lookup);
        }

        return $lookup;
    }

    /**
     * @param  array{member_ids: array<int, true>, user_ids: array<int, true>, phones: array<string, true>, niks: array<string, true>, names: array<string, true>}  $lookup
     */
    protected function addPresenceToLookupSets(EventPresence $presence, array &$lookup): void
    {
        if ($presence->member_id) {
            $lookup['member_ids'][(int) $presence->member_id] = true;
        }
        if ($presence->user_id) {
            $lookup['user_ids'][(int) $presence->user_id] = true;
        }

        $phoneKey = $this->normalizePhoneForMatch($presence->phone);
        if ($phoneKey !== '') {
            $lookup['phones'][$phoneKey] = true;
        }

        $nikKey = strtolower(trim((string) $presence->nik_or_member_number));
        if ($nikKey !== '') {
            $lookup['niks'][$nikKey] = true;
        }

        $nameKey = strtolower(trim((string) $presence->name));
        if ($nameKey !== '') {
            $lookup['names'][$nameKey] = true;
        }
    }

    /**
     * @param  array{member_ids: array<int, true>, user_ids: array<int, true>, phones: array<string, true>, niks: array<string, true>, names: array<string, true>}  $lookup
     */
    protected function isRsvpAlreadyInPresences(EventRsvp $rsvp, array $lookup): bool
    {
        if ($rsvp->member_id && isset($lookup['member_ids'][(int) $rsvp->member_id])) {
            return true;
        }
        if ($rsvp->user_id && isset($lookup['user_ids'][(int) $rsvp->user_id])) {
            return true;
        }

        $phoneKey = $this->normalizePhoneForMatch($rsvp->phone);
        if ($phoneKey !== '' && isset($lookup['phones'][$phoneKey])) {
            return true;
        }

        $nikKey = strtolower(trim((string) $rsvp->nik_or_member_number));
        if ($nikKey !== '' && isset($lookup['niks'][$nikKey])) {
            return true;
        }

        if (! $rsvp->member_id && ! $rsvp->user_id && $phoneKey === '' && $nikKey === '') {
            $nameKey = strtolower(trim((string) $rsvp->name));
            if ($nameKey !== '' && isset($lookup['names'][$nameKey])) {
                return true;
            }
        }

        return false;
    }

    protected function createPresenceFromRsvp(Event $event, EventRsvp $rsvp, EventCertificateService $certificateService): EventPresence
    {
        $syncNote = 'Disinkronkan dari Konfirmasi Kehadiran';
        $notes = trim((string) $rsvp->notes) !== ''
            ? trim((string) $rsvp->notes).' ('.$syncNote.')'
            : $syncNote;

        $presence = EventPresence::create([
            'event_id' => $event->id,
            'member_id' => $rsvp->member_id,
            'user_id' => $rsvp->user_id,
            'name' => $rsvp->name,
            'nik_or_member_number' => $rsvp->nik_or_member_number,
            'phone' => $rsvp->phone,
            'institution_or_pac' => $rsvp->institution_or_pac,
            'notes' => $notes,
            'attended_at' => $rsvp->confirmed_at ?? $event->presence_start_at ?? now(),
            'ip_address' => $rsvp->ip_address,
        ]);

        if ($event->certificate_enabled) {
            $presence = $certificateService->issueCertificate($presence);
        }

        return $presence;
    }

    public function show(Request $request, $id)
    {
        $event = Event::with(['presences.member', 'presences.user', 'creator', 'section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac'])
            ->withCount(['presences', 'rsvps', 'attendingRsvps'])
            ->findOrFail($id);

        $user = auth()->user();
        $this->ensureCanViewEvent($event, $user);

        $presenceSearch = trim((string) $request->query('presence_search', ''));
        $rsvpSearch = trim((string) $request->query('rsvp_search', ''));
        $ajaxSection = $request->ajax() ? (string) $request->query('ajax_section', '') : '';

        $allowedRsvpSorts = ['name', 'attendance_status', 'phone', 'institution_or_pac', 'notes', 'confirmed_at'];
        $allowedPresenceSorts = ['name', 'nik_or_member_number', 'phone', 'institution_or_pac', 'attended_at', 'certificate_number'];

        [$rsvpSort, $rsvpDir] = $this->resolveSort($request, 'rsvp_sort', 'rsvp_dir', $allowedRsvpSorts, 'confirmed_at', 'desc');
        [$presenceSort, $presenceDir] = $this->resolveSort($request, 'presence_sort', 'presence_dir', $allowedPresenceSorts, 'attended_at', 'desc');

        $canManageEvent = $user->canManageEvent($event);

        if ($ajaxSection === 'rsvps') {
            $rsvps = $this->buildRsvpsQuery($event, $rsvpSearch, $rsvpSort, $rsvpDir)
                ->paginate(20, ['*'], 'rsvp_page')
                ->appends($request->except(['ajax_section', '_t']));

            $presenceLookup = $this->buildPresenceLookupSets($event);
            $syncedRsvpIds = [];
            foreach ($rsvps as $r) {
                if ($this->isRsvpAlreadyInPresences($r, $presenceLookup)) {
                    $syncedRsvpIds[$r->id] = true;
                }
            }

            return view('admin.events.partials.rsvp_table', compact('event', 'rsvps', 'rsvpSearch', 'rsvpSort', 'rsvpDir', 'syncedRsvpIds', 'canManageEvent'));
        }

        if ($ajaxSection === 'presences') {
            $presences = $this->buildPresencesQuery($event, $presenceSearch, $presenceSort, $presenceDir)
                ->paginate(20)
                ->appends($request->except(['ajax_section', '_t']));

            return view('admin.events.partials.presence_table', compact('event', 'presences', 'presenceSearch', 'presenceSort', 'presenceDir'));
        }

        $presences = $this->buildPresencesQuery($event, $presenceSearch, $presenceSort, $presenceDir)
            ->paginate(20)
            ->appends($request->except(['ajax_section', '_t']));

        $rsvps = $this->buildRsvpsQuery($event, $rsvpSearch, $rsvpSort, $rsvpDir)
            ->paginate(20, ['*'], 'rsvp_page')
            ->appends($request->except(['ajax_section', '_t']));

        $presenceLookup = $this->buildPresenceLookupSets($event);
        $syncedRsvpIds = [];
        foreach ($rsvps as $r) {
            if ($this->isRsvpAlreadyInPresences($r, $presenceLookup)) {
                $syncedRsvpIds[$r->id] = true;
            }
        }

        $unsyncedAttendingRsvpCount = 0;
        $attendingRsvps = $event->rsvps()
            ->where('attendance_status', EventRsvp::STATUS_HADIR)
            ->select(['id', 'member_id', 'user_id', 'phone', 'nik_or_member_number', 'name'])
            ->get();
        foreach ($attendingRsvps as $attendingRsvp) {
            if (! $this->isRsvpAlreadyInPresences($attendingRsvp, $presenceLookup)) {
                $unsyncedAttendingRsvpCount++;
            }
        }

        $rsvpCounts = [
            'hadir' => $event->rsvps()->where('attendance_status', EventRsvp::STATUS_HADIR)->count(),
            'ragu' => $event->rsvps()->where('attendance_status', EventRsvp::STATUS_RAGU)->count(),
            'tidak_hadir' => $event->rsvps()->where('attendance_status', EventRsvp::STATUS_TIDAK_HADIR)->count(),
        ];
        $rsvpCounts['total'] = $rsvpCounts['hadir'] + $rsvpCounts['ragu'] + $rsvpCounts['tidak_hadir'];

        [$formSections, $formWorkgroups] = $this->resolveFormOwners($user);
        $sections = $formSections;

        return view('admin.events.show', compact(
            'event',
            'presences',
            'rsvps',
            'rsvpCounts',
            'rsvpSearch',
            'rsvpSort',
            'rsvpDir',
            'syncedRsvpIds',
            'unsyncedAttendingRsvpCount',
            'presenceSearch',
            'presenceSort',
            'presenceDir',
            'sections',
            'formSections',
            'formWorkgroups'
        ));
    }

    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $this->normalizeOwnerInput($request);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'section_id' => 'nullable|exists:sections,id',
            'workgroup_id' => 'nullable|exists:workgroups,id',
            'program_id' => 'nullable|exists:programs,id',
            'budget' => 'nullable|numeric|min:0',
            'location' => 'required|string|max:255',
            'method' => 'required|in:daring,luring',
            'meeting_link' => 'nullable|required_if:method,daring|url|max:500',
            'event_date' => 'required|date',
            'start_time' => 'required|string|max:10',
            'end_time' => 'required|string|max:10',
            'presence_start_at' => 'required|date',
            'presence_end_at' => 'required|date|after_or_equal:presence_start_at',
            'rsvp_enabled' => 'nullable|boolean',
            'rsvp_deadline_at' => 'nullable|date',
            'certificate_enabled' => 'nullable|boolean',
            'status' => 'required|in:planned,completed,cancelled',
        ]);

        if ($request->has('rsvp_enabled')) {
            $validated['rsvp_enabled'] = $request->boolean('rsvp_enabled');
        } else {
            unset($validated['rsvp_enabled']);
        }

        if ($request->has('certificate_enabled')) {
            $validated['certificate_enabled'] = $request->boolean('certificate_enabled');
        } else {
            unset($validated['certificate_enabled']);
        }

        if (! empty($validated['program_id']) && empty($validated['section_id']) && empty($validated['workgroup_id'])) {
            $prog = Program::find($validated['program_id']);
            $validated['section_id'] = $prog?->section_id;
            $validated['workgroup_id'] = $prog?->workgroup_id;
        }

        if (! empty($validated['workgroup_id'])) {
            $validated['section_id'] = null;
            $canManageNewOwner = auth()->user()->canManageWorkgroupProgramOrEvent((int) $validated['workgroup_id']);
        } else {
            $validated['workgroup_id'] = null;
            $newSectionId = ! empty($validated['section_id']) ? (int) $validated['section_id'] : null;
            $canManageNewOwner = auth()->user()->canManageSectionProgramOrEvent($newSectionId);
        }

        if (! auth()->user()->canManageEvent($event) || ! $canManageNewOwner) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk memperbarui kegiatan pada seksi / pokja ini.',
                ], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui kegiatan pada seksi / pokja ini.');
        }

        $event->update($validated);

        AuditLog::record(auth()->id(), 'Edit Kegiatan', "Memperbarui Kegiatan: {$event->title}");

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Data kegiatan '{$event->title}' berhasil diperbarui.",
            ]);
        }

        return back()->with('success', "Data kegiatan '{$event->title}' berhasil diperbarui.");
    }

    public function uploadReport(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        if (! auth()->user()->canManageEvent($event)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunggah dokumen kegiatan pada seksi / pokja ini.');
        }

        $request->validate([
            'lpj_file' => 'nullable|file|mimes:pdf|max:10240', // Max 10MB PDF
            'photos.*' => 'nullable|image|mimes:jpeg,png,jpg|max:5048',
        ]);

        // Upload LPJ PDF jika ada
        if ($request->hasFile('lpj_file')) {
            if ($event->lpj_file && Storage::disk('public')->exists($event->lpj_file)) {
                Storage::disk('public')->delete($event->lpj_file);
            }
            $event->lpj_file = $request->file('lpj_file')->store('event_lpj', 'public');
        }

        // Upload Photos jika ada
        if ($request->hasFile('photos')) {
            $existingPhotos = $event->documentation_photos ?? [];
            foreach ($request->file('photos') as $photoFile) {
                $path = $photoFile->store('event_photos', 'public');
                $existingPhotos[] = $path;
            }
            $event->documentation_photos = $existingPhotos;
        }

        // Tandai status kegiatan sebagai terlaksana jika belum
        if ($event->status !== 'completed') {
            $event->status = 'completed';
        }

        $event->save();

        AuditLog::record(auth()->id(), 'Upload Dokumen Kegiatan', "Upload LPJ/Foto untuk kegiatan: {$event->title}");

        return back()->with('success', 'Laporan Pertanggungjawaban (LPJ) & Foto Dokumentasi berhasil diunggah.');
    }

    public function deletePhoto(Request $request, $id, $index)
    {
        $event = Event::findOrFail($id);

        if (! auth()->user()->canManageEvent($event)) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus foto kegiatan pada seksi / pokja ini.');
        }

        $photos = $event->documentation_photos ?? [];

        if (isset($photos[$index])) {
            $photoPath = $photos[$index];
            if (Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }
            unset($photos[$index]);
            $event->documentation_photos = array_values($photos);
            $event->save();
        }

        return back()->with('success', 'Foto dokumentasi berhasil dihapus.');
    }

    public function addMediaLink(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        if (! auth()->user()->canManageEvent($event)) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambahkan tautan pemberitaan pada kegiatan ini.');
        }

        $rawItems = $request->input('media_links');
        if (! is_array($rawItems)) {
            $rawItems = [[
                'media_name' => $request->input('media_name'),
                'title' => $request->input('title'),
                'url' => $request->input('url'),
            ]];
        }

        $filteredItems = array_values(array_filter($rawItems, function ($item) {
            return is_array($item) && (
                trim((string) ($item['url'] ?? '')) !== ''
                || trim((string) ($item['media_name'] ?? '')) !== ''
                || trim((string) ($item['title'] ?? '')) !== ''
            );
        }));

        $request->merge(['media_links' => $filteredItems]);

        $validated = $request->validate([
            'media_links' => 'required|array|min:1',
            'media_links.*.media_name' => 'nullable|string|max:150',
            'media_links.*.title' => 'nullable|string|max:255',
            'media_links.*.url' => 'required|url|max:1000',
        ], [
            'media_links.required' => 'Masukkan minimal satu tautan pemberitaan media online.',
            'media_links.*.url.required' => 'Link / URL pemberitaan wajib diisi.',
            'media_links.*.url.url' => 'Format link pemberitaan tidak valid (gunakan awalan https:// atau http://).',
        ]);

        $existingLinks = $event->media_links ?? [];

        foreach ($validated['media_links'] as $item) {
            $url = trim($item['url']);
            $mediaName = trim((string) ($item['media_name'] ?? ''));
            if ($mediaName === '') {
                $host = parse_url($url, PHP_URL_HOST) ?: 'Media Online';
                $mediaName = preg_replace('/^www\./i', '', $host);
            }

            $title = trim((string) ($item['title'] ?? ''));

            $existingLinks[] = [
                'media_name' => $mediaName,
                'title' => $title !== '' ? $title : null,
                'url' => $url,
                'added_at' => now()->toIso8601String(),
            ];
        }

        $event->media_links = $existingLinks;
        $event->save();

        $addedCount = count($validated['media_links']);
        AuditLog::record(auth()->id(), 'Tambah Pemberitaan Media', "Menambahkan {$addedCount} tautan pemberitaan media online untuk kegiatan: {$event->title}");

        return back()->with('success', "{$addedCount} tautan pemberitaan media online berhasil ditambahkan.");
    }

    public function deleteMediaLink(Request $request, $id, $index)
    {
        $event = Event::findOrFail($id);

        if (! auth()->user()->canManageEvent($event)) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus tautan pemberitaan pada kegiatan ini.');
        }

        $mediaLinks = $event->media_links ?? [];

        if (isset($mediaLinks[$index])) {
            unset($mediaLinks[$index]);
            $event->media_links = array_values($mediaLinks);
            $event->save();

            AuditLog::record(auth()->id(), 'Hapus Pemberitaan Media', "Menghapus tautan pemberitaan media online dari kegiatan: {$event->title}");
        }

        return back()->with('success', 'Tautan pemberitaan media online berhasil dihapus.');
    }

    public function generateCertificates(Request $request, int $id, EventCertificateService $certificateService)
    {
        $event = Event::findOrFail($id);

        if (! auth()->user()->canManageEvent($event)) {
            abort(403, 'Anda tidak memiliki hak akses untuk menerbitkan sertifikat pada kegiatan ini.');
        }

        if (! $event->certificate_enabled) {
            $event->certificate_enabled = true;
            $event->save();
        }

        $issuedCount = $certificateService->issueCertificatesForEvent($event);

        AuditLog::record(auth()->id(), 'Terbitkan Sertifikat Kegiatan', "Menerbitkan {$issuedCount} sertifikat peserta untuk kegiatan: {$event->title}");

        $message = $issuedCount > 0
            ? "{$issuedCount} nomor sertifikat baru berhasil diterbitkan dan siap diunduh dalam format PDF."
            : 'Seluruh peserta presensi pada kegiatan ini telah memiliki nomor sertifikat dan siap diunduh (PDF).';

        return back()->with('success', $message);
    }

    public function previewCertificate(Request $request, int $id, EventCertificateService $certificateService)
    {
        $event = Event::with(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac'])->findOrFail($id);

        if (! auth()->user()->canPreviewEventCertificate($event)) {
            abort(403, 'Hanya Admin, Ketua, dan Sekretaris yang dapat melihat preview contoh sertifikat kegiatan.');
        }

        if (! $event->certificate_enabled) {
            abort(404, 'Sertifikat tidak diaktifkan untuk kegiatan ini.');
        }

        $pdf = $certificateService->generateSamplePdf($event);
        $filename = 'Contoh-Sertifikat-'.(Str::slug(Str::limit((string) $event->title, 45, '')) ?: 'kegiatan').'.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function downloadCertificate(Request $request, int $id, int $presenceId, EventCertificateService $certificateService)
    {
        $event = Event::with(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac'])->findOrFail($id);

        $user = auth()->user();
        $isPacScoped = $user->isOfficerPac() && ! ($user->isSuperAdmin() || $user->isAdminKota() || $user->role === 'admin');
        if ($isPacScoped) {
            $pacId = (int) $user->getManagedPacId();
            $eventPacId = $event->section?->pac_id ?? $event->workgroup?->pac_id;
            if ($eventPacId !== null && (int) $eventPacId !== $pacId) {
                abort(403, 'Anda hanya dapat mengunduh sertifikat kegiatan di wilayah PAC Anda.');
            }
        }

        if (! $event->isCertificateDownloadable()) {
            abort(403, $event->certificate_unavailable_message);
        }

        $presence = $event->presences()->findOrFail($presenceId);

        $pdf = $certificateService->generatePdf($presence);
        $filename = $certificateService->buildDownloadFilename($presence);

        if ($request->boolean('preview')) {
            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
            ]);
        }

        return $pdf->download($filename);
    }

    public function syncRsvpsToPresences(Request $request, int $id, EventCertificateService $certificateService)
    {
        $event = Event::with(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac'])->findOrFail($id);

        if (! auth()->user()->canManageEvent($event)) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyinkronkan peserta konfirmasi ke daftar presensi pada kegiatan ini.');
        }

        $lookup = $this->buildPresenceLookupSets($event);
        $attendingRsvps = $event->rsvps()
            ->where('attendance_status', EventRsvp::STATUS_HADIR)
            ->orderBy('confirmed_at')
            ->orderBy('id')
            ->get();

        $addedCount = 0;
        foreach ($attendingRsvps as $rsvp) {
            if ($this->isRsvpAlreadyInPresences($rsvp, $lookup)) {
                continue;
            }

            $presence = $this->createPresenceFromRsvp($event, $rsvp, $certificateService);
            $this->addPresenceToLookupSets($presence, $lookup);
            $addedCount++;
        }

        if ($addedCount > 0) {
            AuditLog::record(
                auth()->id(),
                'Sinkronkan Konfirmasi ke Presensi',
                "Memasukkan {$addedCount} peserta konfirmasi kehadiran ke daftar presensi untuk kegiatan: {$event->title}"
            );

            $certNote = $event->certificate_enabled
                ? ' Nomor sertifikat otomatis telah diterbitkan sehingga peserta dapat mengunduh sertifikat PDF.'
                : '';

            return back()->with('success', "{$addedCount} peserta konfirmasi kehadiran berhasil dimasukkan ke daftar presensi.{$certNote}");
        }

        return back()->with('success', 'Seluruh peserta konfirmasi (Akan Hadir) sudah tercatat pada daftar presensi.');
    }

    public function syncSingleRsvpToPresence(Request $request, int $id, int $rsvpId, EventCertificateService $certificateService)
    {
        $event = Event::with(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac'])->findOrFail($id);

        if (! auth()->user()->canManageEvent($event)) {
            abort(403, 'Anda tidak memiliki hak akses untuk memasukkan peserta ke daftar presensi pada kegiatan ini.');
        }

        $rsvp = $event->rsvps()->findOrFail($rsvpId);
        $lookup = $this->buildPresenceLookupSets($event);

        if ($this->isRsvpAlreadyInPresences($rsvp, $lookup)) {
            return back()->with('success', "Peserta '{$rsvp->name}' sudah tercatat pada daftar presensi.");
        }

        $this->createPresenceFromRsvp($event, $rsvp, $certificateService);

        AuditLog::record(
            auth()->id(),
            'Sinkronkan Konfirmasi ke Presensi',
            "Memasukkan peserta konfirmasi '{$rsvp->name}' ke daftar presensi untuk kegiatan: {$event->title}"
        );

        $certNote = $event->certificate_enabled
            ? ' dan nomor sertifikat otomatis telah diterbitkan.'
            : '.';

        return back()->with('success', "Peserta '{$rsvp->name}' berhasil dimasukkan ke daftar presensi{$certNote}");
    }

    public function searchMembersForPresence(Request $request, int $id)
    {
        $event = Event::with(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac'])->findOrFail($id);

        if (! auth()->user()->canAddManualEventPresence($event)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin, Ketua, dan Sekretaris yang dapat memasukkan presensi manual.',
            ], 403);
        }

        $q = trim((string) $request->query('q', ''));
        $lookup = $this->buildPresenceLookupSets($event);

        $membersQuery = Member::with(['activePosition.pac', 'pac', 'mwc'])
            ->where(function ($sub) {
                $sub->whereIn('membership_status', ['terverifikasi', 'pengurus'])
                    ->orWhereHas('activePosition');
            });

        if ($q !== '') {
            $membersQuery->where('full_name', 'like', "%{$q}%");
        }

        $members = $membersQuery
            ->orderBy('full_name')
            ->limit(25)
            ->get()
            ->map(function (Member $member) use ($lookup) {
                $phoneKey = $this->normalizePhoneForMatch($member->phone);
                $nikKey = strtolower(trim((string) ($member->member_number ?: $member->nik)));
                $alreadyPresent = isset($lookup['member_ids'][(int) $member->id])
                    || ($member->user_id && isset($lookup['user_ids'][(int) $member->user_id]))
                    || ($phoneKey !== '' && isset($lookup['phones'][$phoneKey]))
                    || ($nikKey !== '' && isset($lookup['niks'][$nikKey]));

                $institution = $member->pac?->display_name
                    ?? $member->activePosition?->pac?->display_name
                    ?? $member->mwc?->name
                    ?? 'PC ISNU Kota Surabaya';

                return [
                    'id' => $member->id,
                    'full_name' => $member->full_name,
                    'member_number' => $member->member_number ?: '-',
                    'phone' => $member->phone ?: '-',
                    'institution' => $institution,
                    'position_title' => $member->activePosition?->position_title,
                    'membership_status' => $member->membership_status,
                    'is_pengurus' => $member->membership_status === 'pengurus' || $member->activePosition !== null,
                    'already_present' => $alreadyPresent,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'members' => $members,
        ]);
    }

    public function storeManualPresence(Request $request, int $id, EventCertificateService $certificateService)
    {
        $event = Event::with(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac'])->findOrFail($id);

        if (! auth()->user()->canAddManualEventPresence($event)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya Admin, Ketua, dan Sekretaris yang dapat memasukkan presensi manual.',
                ], 403);
            }
            abort(403, 'Hanya Admin, Ketua, dan Sekretaris yang dapat memasukkan presensi manual.');
        }

        $validated = $request->validate([
            'member_ids' => 'required|array|min:1',
            'member_ids.*' => 'required|integer|exists:members,id',
            'notes' => 'nullable|string|max:255',
        ], [
            'member_ids.required' => 'Pilih minimal satu anggota atau pengurus SIKAP terlebih dahulu.',
            'member_ids.min' => 'Pilih minimal satu anggota atau pengurus SIKAP terlebih dahulu.',
        ]);

        $memberIds = array_values(array_unique(array_map('intval', $validated['member_ids'])));

        $members = Member::with(['user', 'pac', 'mwc', 'activePosition.pac'])
            ->whereIn('id', $memberIds)
            ->where(function ($sub) {
                $sub->whereIn('membership_status', ['terverifikasi', 'pengurus'])
                    ->orWhereHas('activePosition');
            })
            ->get();

        if ($members->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta yang dipilih bukan anggota/pengurus terverifikasi di SIKAP.',
            ], 422);
        }

        $lookup = $this->buildPresenceLookupSets($event);
        $actorName = auth()->user()->name;
        $customNote = trim((string) ($validated['notes'] ?? ''));
        $noteSuffix = "Input Manual oleh {$actorName}";
        $finalNote = $customNote !== '' ? "{$customNote} ({$noteSuffix})" : $noteSuffix;

        $addedCount = 0;
        $skippedCount = 0;
        $addedNames = [];

        foreach ($members as $member) {
            $phoneKey = $this->normalizePhoneForMatch($member->phone ?: $member->user?->phone);
            $nikKey = strtolower(trim((string) ($member->member_number ?: $member->nik)));
            $alreadyPresent = isset($lookup['member_ids'][(int) $member->id])
                || ($member->user_id && isset($lookup['user_ids'][(int) $member->user_id]))
                || ($phoneKey !== '' && isset($lookup['phones'][$phoneKey]))
                || ($nikKey !== '' && isset($lookup['niks'][$nikKey]));

            if ($alreadyPresent) {
                $skippedCount++;

                continue;
            }

            $institution = $member->pac?->display_name
                ?? $member->activePosition?->pac?->display_name
                ?? $member->mwc?->name
                ?? 'PC ISNU Kota Surabaya';

            $presence = EventPresence::create([
                'event_id' => $event->id,
                'member_id' => $member->id,
                'user_id' => $member->user_id,
                'name' => $member->full_name,
                'nik_or_member_number' => $member->member_number ?: $member->nik,
                'phone' => $member->phone ?: $member->user?->phone,
                'institution_or_pac' => $institution,
                'notes' => $finalNote,
                'attended_at' => now(),
                'ip_address' => $request->ip(),
            ]);

            if ($event->certificate_enabled) {
                $presence = $certificateService->issueCertificate($presence);
            }

            $this->addPresenceToLookupSets($presence, $lookup);
            $addedCount++;
            $addedNames[] = $member->full_name;
        }

        if ($addedCount > 0) {
            AuditLog::record(
                auth()->id(),
                'Input Presensi Manual',
                "Memasukkan {$addedCount} anggota/pengurus SIKAP secara manual ke presensi kegiatan '{$event->title}': ".implode(', ', array_slice($addedNames, 0, 5))
            );
        }

        $presenceSearch = trim((string) $request->query('presence_search', ''));
        $allowedPresenceSorts = ['name', 'nik_or_member_number', 'phone', 'institution_or_pac', 'attended_at', 'certificate_number'];
        [$presenceSort, $presenceDir] = $this->resolveSort($request, 'presence_sort', 'presence_dir', $allowedPresenceSorts, 'attended_at', 'desc');

        $presences = $this->buildPresencesQuery($event, $presenceSearch, $presenceSort, $presenceDir)
            ->paginate(20)
            ->appends($request->except(['ajax_section', '_t']));

        $tableHtml = view('admin.events.partials.presence_table', compact(
            'event',
            'presences',
            'presenceSearch',
            'presenceSort',
            'presenceDir'
        ))->render();

        $totalPresences = $event->presences()->count();

        if ($addedCount > 0) {
            $certNote = $event->certificate_enabled ? ' Nomor sertifikat otomatis telah diterbitkan.' : '';
            $skipNote = $skippedCount > 0 ? " ({$skippedCount} peserta dilewati karena sudah tercatat)." : '';
            $message = "{$addedCount} anggota/pengurus SIKAP berhasil ditambahkan ke daftar presensi.{$certNote}{$skipNote}";
        } else {
            $message = 'Seluruh anggota/pengurus yang dipilih sudah tercatat pada daftar presensi.';
        }

        return response()->json([
            'success' => true,
            'added_count' => $addedCount,
            'skipped_count' => $skippedCount,
            'total_presences' => $totalPresences,
            'message' => $message,
            'table_html' => $tableHtml,
        ], $addedCount > 0 ? 201 : 200);
    }

    public function exportRsvpsPdf(Request $request, int $id)
    {
        $event = Event::with(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac'])->findOrFail($id);
        $this->ensureCanViewEvent($event, auth()->user(), 'Anda hanya dapat mengekspor data kegiatan di wilayah PAC Anda.');

        $search = trim((string) $request->query('rsvp_search', ''));
        $allowedRsvpSorts = ['name', 'attendance_status', 'phone', 'institution_or_pac', 'notes', 'confirmed_at'];
        [$sort, $dir] = $this->resolveSort($request, 'rsvp_sort', 'rsvp_dir', $allowedRsvpSorts, 'confirmed_at', 'asc');
        $rsvps = $this->buildRsvpsQuery($event, $search, $sort, $dir)->get();

        $rsvpCounts = [
            'hadir' => $rsvps->where('attendance_status', EventRsvp::STATUS_HADIR)->count(),
            'ragu' => $rsvps->where('attendance_status', EventRsvp::STATUS_RAGU)->count(),
            'tidak_hadir' => $rsvps->where('attendance_status', EventRsvp::STATUS_TIDAK_HADIR)->count(),
            'total' => $rsvps->count(),
        ];

        $logoPath = public_path('images/logo_isnu.png');
        $logoDataUri = file_exists($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('pdf.event_rsvps', [
            'event' => $event,
            'rsvps' => $rsvps,
            'rsvpCounts' => $rsvpCounts,
            'search' => $search,
            'logoDataUri' => $logoDataUri,
            'printedAt' => now(),
        ])->setPaper('a4', 'landscape');

        $filename = 'Konfirmasi-Kehadiran-'.(Str::slug(Str::limit((string) $event->title, 45, '')) ?: 'kegiatan').'.pdf';

        return $pdf->download($filename);
    }

    public function exportPresencesPdf(Request $request, int $id)
    {
        $event = Event::with(['section.pac', 'workgroup.pac', 'program.section.pac', 'program.workgroup.pac'])->findOrFail($id);
        $this->ensureCanViewEvent($event, auth()->user(), 'Anda hanya dapat mengekspor data kegiatan di wilayah PAC Anda.');

        $search = trim((string) $request->query('presence_search', ''));
        $allowedPresenceSorts = ['name', 'nik_or_member_number', 'phone', 'institution_or_pac', 'attended_at', 'certificate_number'];
        [$sort, $dir] = $this->resolveSort($request, 'presence_sort', 'presence_dir', $allowedPresenceSorts, 'attended_at', 'asc');
        $presences = $this->buildPresencesQuery($event, $search, $sort, $dir)->get();

        $logoPath = public_path('images/logo_isnu.png');
        $logoDataUri = file_exists($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('pdf.event_presences', [
            'event' => $event,
            'presences' => $presences,
            'search' => $search,
            'logoDataUri' => $logoDataUri,
            'printedAt' => now(),
        ])->setPaper('a4', 'landscape');

        $filename = 'Daftar-Kehadiran-'.(Str::slug(Str::limit((string) $event->title, 45, '')) ?: 'kegiatan').'.pdf';

        return $pdf->download($filename);
    }

    public function destroy(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        if (! auth()->user()->canManageEvent($event)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menghapus kegiatan pada seksi / pokja ini.',
                ], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus kegiatan pada seksi / pokja ini.');
        }

        $title = $event->title;

        // Delete LPJ
        if ($event->lpj_file && Storage::disk('public')->exists($event->lpj_file)) {
            Storage::disk('public')->delete($event->lpj_file);
        }

        // Delete Photos
        if ($event->documentation_photos) {
            foreach ($event->documentation_photos as $p) {
                if (Storage::disk('public')->exists($p)) {
                    Storage::disk('public')->delete($p);
                }
            }
        }

        $event->delete();

        AuditLog::record(auth()->id(), 'Hapus Kegiatan', "Menghapus kegiatan: {$title}");

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Kegiatan '{$title}' berhasil dihapus.",
            ]);
        }

        return redirect()->route('admin.events.index')->with('success', "Kegiatan '{$title}' berhasil dihapus.");
    }
}
