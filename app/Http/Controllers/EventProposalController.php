<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventProposal;
use App\Models\Program;
use App\Models\Section;
use App\Models\User;
use App\Models\Workgroup;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventProposalController extends Controller
{
    /**
     * Memastikan user adalah anggota terverifikasi, pengurus ISNU, atau admin SIKAP.
     */
    protected function authorizeProposalAccess(Request $request): void
    {
        if (! auth()->user()?->canSubmitEventProposal()) {
            $message = 'Menu Usulan Kegiatan hanya dapat digunakan oleh anggota terverifikasi dan pengurus ISNU yang terdaftar di SIKAP.';
            if ($request->ajax() || $request->wantsJson()) {
                abort(response()->json(['success' => false, 'message' => $message], 403));
            }
            abort(403, $message);
        }
    }

    /**
     * Memastikan user adalah Ketua atau Sekretaris PC ISNU untuk menyetujui / menolak usulan.
     */
    protected function authorizeApproval(Request $request): void
    {
        if (! auth()->user()?->canApproveEventProposal()) {
            $message = 'Hanya Ketua atau Sekretaris PC ISNU yang berwenang memasukkan usulan menjadi kegiatan resmi ISNU.';
            if ($request->ajax() || $request->wantsJson()) {
                abort(response()->json(['success' => false, 'message' => $message], 403));
            }
            abort(403, $message);
        }
    }

    /**
     * Membangun snapshot identitas pengusul dari akun SIKAP yang sedang login.
     *
     * @return array{
     *     member_id: int|null,
     *     proposer_name: string,
     *     proposer_member_number: string|null,
     *     proposer_nik: string|null,
     *     proposer_phone: string|null,
     *     proposer_status: string,
     *     proposer_origin: string
     * }
     */
    protected function buildProposerIdentity(User $user): array
    {
        $user->loadMissing(['member.pac', 'member.activePosition.pac', 'member.activePosition.section']);
        $member = $user->member;
        $position = $member?->activePosition;

        $proposerStatus = 'Anggota ISNU';
        $proposerOrigin = 'PC ISNU Kota Surabaya';

        if ($position) {
            $levelLabel = $position->level ?: ($user->isOfficerPac() ? 'PAC ISNU' : 'PC ISNU');
            $pacName = $position->pac?->display_name;
            $levelWithPac = $pacName ? "{$pacName}" : $levelLabel;
            $proposerStatus = "Pengurus ({$position->position_title} - {$levelWithPac})";

            if ($pacName) {
                $proposerOrigin = $pacName;
            } elseif ($position->section) {
                $proposerOrigin = 'PC ISNU Kota Surabaya — '.$position->section->name;
            } else {
                $proposerOrigin = 'PC ISNU Kota Surabaya';
            }
        } elseif ($member && $member->membership_status === 'pengurus') {
            $proposerStatus = 'Pengurus ISNU';
            $proposerOrigin = $member->pac?->display_name ?? 'PC ISNU Kota Surabaya';
        } elseif ($member && $member->membership_status === 'terverifikasi') {
            $proposerStatus = 'Anggota Terverifikasi';
            if ($member->pac) {
                $proposerOrigin = $member->pac->display_name;
            } elseif (! empty($member->kecamatan)) {
                $proposerOrigin = 'Kec. '.$member->kecamatan;
            }
        } elseif ($user->isSystemAdmin()) {
            $proposerStatus = 'Administrator SIKAP';
        }

        return [
            'member_id' => $member?->id,
            'proposer_name' => $member?->full_name ?: $user->name,
            'proposer_member_number' => $member?->member_number,
            'proposer_nik' => $member?->nik,
            'proposer_phone' => $member?->phone ?: $user->phone,
            'proposer_status' => $proposerStatus,
            'proposer_origin' => $proposerOrigin,
        ];
    }

    /**
     * Memetakan pilihan `owner_key` ke `section_id`, `workgroup_id`, dan `category_label`.
     *
     * @return array{section_id: int|null, workgroup_id: int|null, category_label: string}
     */
    protected function resolveCategoryOwner(?string $ownerKey): array
    {
        $ownerKey = trim((string) $ownerKey);

        if (str_starts_with($ownerKey, 'section:')) {
            $sectionId = (int) substr($ownerKey, strlen('section:'));
            $section = Section::find($sectionId);
            if ($section) {
                return [
                    'section_id' => $section->id,
                    'workgroup_id' => null,
                    'category_label' => $section->name,
                ];
            }
        }

        if (str_starts_with($ownerKey, 'workgroup:')) {
            $workgroupId = (int) substr($ownerKey, strlen('workgroup:'));
            $workgroup = Workgroup::find($workgroupId);
            if ($workgroup) {
                return [
                    'section_id' => null,
                    'workgroup_id' => $workgroup->id,
                    'category_label' => 'Pokja: '.$workgroup->name,
                ];
            }
        }

        return [
            'section_id' => null,
            'workgroup_id' => null,
            'category_label' => 'Umum / Lintas Bidang PC ISNU',
        ];
    }

    /**
     * Membangun query dasar usulan kegiatan sesuai hak akses user.
     */
    protected function scopedProposalQuery(User $user)
    {
        $query = EventProposal::with(['section', 'workgroup', 'reviewer', 'event', 'member']);

        if ($user->canViewAllEventProposals()) {
            return $query;
        }

        $sectionId = $user->isOfficerPc() ? $user->getOfficerSectionId() : null;

        return $query->where(function ($q) use ($user, $sectionId) {
            $q->where('user_id', $user->id);
            if ($sectionId !== null) {
                $q->orWhere('section_id', $sectionId);
            }
        });
    }

    /**
     * Menampilkan halaman daftar & pengajuan Usulan Kegiatan.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorizeProposalAccess($request);

        $user = auth()->user();
        $isAdminArea = $request->routeIs('admin.*');
        $routePrefix = $isAdminArea ? 'admin.event_proposals' : 'member.event_proposals';
        $canApprove = $user->canApproveEventProposal();
        $canViewAll = $user->canViewAllEventProposals();

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $ownerFilter = trim((string) $request->query('owner_key', ''));

        $baseQuery = $this->scopedProposalQuery($user);

        // Statistik ringkas
        $statsBase = clone $baseQuery;
        $stats = [
            'total' => (clone $statsBase)->count(),
            'menunggu' => (clone $statsBase)->where('status', EventProposal::STATUS_MENUNGGU)->count(),
            'disetujui' => (clone $statsBase)->where('status', EventProposal::STATUS_DISETUJUI)->count(),
            'ditolak' => (clone $statsBase)->where('status', EventProposal::STATUS_DITOLAK)->count(),
        ];

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('objective', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('planned_location', 'like', "%{$search}%")
                    ->orWhere('collaborating_parties', 'like', "%{$search}%")
                    ->orWhere('proposer_name', 'like', "%{$search}%")
                    ->orWhere('proposer_origin', 'like', "%{$search}%")
                    ->orWhere('category_label', 'like', "%{$search}%");
            });
        }

        if (in_array($status, [EventProposal::STATUS_MENUNGGU, EventProposal::STATUS_DISETUJUI, EventProposal::STATUS_DITOLAK], true)) {
            $baseQuery->where('status', $status);
        }

        if ($ownerFilter !== '') {
            if (str_starts_with($ownerFilter, 'section:')) {
                $baseQuery->where('section_id', (int) substr($ownerFilter, strlen('section:')));
            } elseif (str_starts_with($ownerFilter, 'workgroup:')) {
                $baseQuery->where('workgroup_id', (int) substr($ownerFilter, strlen('workgroup:')));
            } elseif ($ownerFilter === 'general') {
                $baseQuery->whereNull('section_id')->whereNull('workgroup_id');
            }
        }

        $proposals = $baseQuery
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 WHEN status = 'disetujui' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $pcSections = Section::with(['programs' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->where('level', 'PC ISNU')
            ->orderBy('name')
            ->get();

        $pcWorkgroups = Workgroup::with(['programs' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->where('level', 'PC ISNU')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $proposerPreview = $this->buildProposerIdentity($user);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'html' => view('event_proposals.partials.list', compact(
                    'proposals',
                    'routePrefix',
                    'canApprove',
                    'canViewAll',
                    'isAdminArea'
                ))->render(),
                'stats' => $stats,
            ]);
        }

        return view('event_proposals.index', compact(
            'proposals',
            'stats',
            'pcSections',
            'pcWorkgroups',
            'proposerPreview',
            'routePrefix',
            'canApprove',
            'canViewAll',
            'isAdminArea',
            'search',
            'status',
            'ownerFilter'
        ));
    }

    /**
     * Membersihkan HTML deskripsi kegiatan dari tag/atribut berbahaya sambil mempertahankan format kaya (TinyMCE).
     */
    protected function sanitizeDescriptionHtml(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $trimmed = trim($html);
        if ($trimmed === '') {
            return null;
        }

        $clean = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $trimmed) ?? $trimmed;

        $allowedTags = '<p><br><strong><b><em><i><u><s><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><table><thead><tbody><tfoot><tr><th><td><a><span><div><hr><sub><sup>';
        $clean = strip_tags($clean, $allowedTags);

        $clean = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data\s*:\s*text\/html):.*?\2/i', '$1=$2#$2', $clean) ?? $clean;

        $plainText = trim(str_replace("\xc2\xa0", ' ', html_entity_decode(strip_tags($clean), ENT_QUOTES, 'UTF-8')));
        if ($plainText === '' && stripos($clean, '<table') === false) {
            return null;
        }

        return trim($clean);
    }

    /**
     * Mengubah deskripsi HTML menjadi teks polos yang rapi saat disalin ke kegiatan resmi ISNU.
     */
    protected function htmlToReadablePlainText(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $text = preg_replace('/<\s*br\s*\/?>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<\s*li[^>]*>/i', '- ', $text) ?? $text;
        $text = preg_replace('/<\/\s*(p|div|li|h[1-6]|tr|blockquote)\s*>/i', "\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = str_replace("\xc2\xa0", ' ', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Menyimpan usulan kegiatan baru dari anggota atau pengurus ISNU.
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorizeProposalAccess($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'objective' => ['required', 'string', 'max:2000'],
            'description' => ['required', 'string', 'max:30000'],
            'planned_date' => ['nullable', 'date'],
            'planned_schedule' => ['required', 'string', 'max:255'],
            'planned_location' => ['required', 'string', 'max:255'],
            'collaborating_parties' => ['nullable', 'string', 'max:2000'],
            'owner_key' => ['required', 'string', 'max:100'],
        ], [
            'title.required' => 'Judul kegiatan wajib diisi.',
            'objective.required' => 'Tujuan kegiatan wajib diisi.',
            'description.required' => 'Deskripsi kegiatan wajib diisi.',
            'planned_schedule.required' => 'Rencana pelaksanaan wajib diisi.',
            'planned_location.required' => 'Rencana tempat pelaksanaan wajib diisi.',
            'owner_key.required' => 'Kategori seksi / bidang pengampu wajib dipilih.',
        ]);

        $sanitizedDescription = $this->sanitizeDescriptionHtml($validated['description']);
        if ($sanitizedDescription === null) {
            return response()->json([
                'success' => false,
                'message' => 'Deskripsi kegiatan wajib diisi.',
                'errors' => [
                    'description' => ['Deskripsi kegiatan wajib diisi.'],
                ],
            ], 422);
        }

        $ownerData = $this->resolveCategoryOwner($validated['owner_key']);
        $user = auth()->user();
        $identity = $this->buildProposerIdentity($user);

        $proposal = EventProposal::create(array_merge([
            'title' => trim($validated['title']),
            'objective' => trim($validated['objective']),
            'description' => $sanitizedDescription,
            'planned_date' => $validated['planned_date'] ?? null,
            'planned_schedule' => trim($validated['planned_schedule']),
            'planned_location' => trim($validated['planned_location']),
            'collaborating_parties' => ! empty($validated['collaborating_parties']) ? trim($validated['collaborating_parties']) : null,
            'user_id' => $user->id,
            'status' => EventProposal::STATUS_MENUNGGU,
        ], $ownerData, $identity));

        AuditLog::record(
            $user->id,
            'Ajukan Usulan Kegiatan',
            "Mengajukan usulan kegiatan: {$proposal->title} (Bidang: {$proposal->category_label})"
        );

        return response()->json([
            'success' => true,
            'message' => 'Usulan kegiatan berhasil dikirim dan menunggu tinjauan Ketua / Sekretaris PC ISNU.',
            'proposal' => $proposal->load(['section', 'workgroup']),
        ]);
    }

    /**
     * Mengembalikan detail usulan kegiatan dalam format JSON (untuk modal detail, edit, dan konversi).
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $this->authorizeProposalAccess($request);

        $proposal = EventProposal::with(['section', 'workgroup', 'reviewer', 'event'])->findOrFail($id);

        if (! auth()->user()->canViewEventProposal($proposal)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk melihat usulan kegiatan ini.',
            ], 403);
        }

        $ownerKey = $proposal->owner_key !== '' ? $proposal->owner_key : 'general';
        $defaultEventDate = $proposal->planned_date
            ? $proposal->planned_date->format('Y-m-d')
            : now()->addDays(7)->format('Y-m-d');

        $plainDescription = $this->htmlToReadablePlainText($proposal->description);
        $composedParts = [
            "Tujuan Kegiatan:\n{$proposal->objective}",
            "Deskripsi Kegiatan:\n{$plainDescription}",
            "Rencana Pelaksanaan Usulan: {$proposal->planned_schedule}",
        ];
        if (! empty($proposal->planned_location)) {
            $composedParts[] = "Rencana Tempat Pelaksanaan: {$proposal->planned_location}";
        }
        if (! empty($proposal->collaborating_parties)) {
            $composedParts[] = "Pihak yang Diajak Kerjasama: {$proposal->collaborating_parties}";
        }
        $composedParts[] = "Diusulkan oleh: {$proposal->proposer_name} ({$proposal->proposer_status})";
        $composedDescription = implode("\n\n", $composedParts);

        return response()->json([
            'success' => true,
            'proposal' => [
                'id' => $proposal->id,
                'title' => $proposal->title,
                'objective' => $proposal->objective,
                'description' => $proposal->description,
                'description_is_html' => preg_match('/<[a-z][\s\S]*>/i', (string) $proposal->description) === 1,
                'planned_date' => $proposal->planned_date?->format('Y-m-d'),
                'planned_date_formatted' => $proposal->planned_date?->translatedFormat('d F Y'),
                'planned_schedule' => $proposal->planned_schedule,
                'planned_location' => $proposal->planned_location,
                'collaborating_parties' => $proposal->collaborating_parties,
                'owner_key' => $ownerKey,
                'owner_label' => $proposal->owner_label,
                'section_id' => $proposal->section_id,
                'workgroup_id' => $proposal->workgroup_id,
                'proposer_name' => $proposal->proposer_name,
                'proposer_member_number' => $proposal->proposer_member_number,
                'proposer_phone' => $proposal->proposer_phone,
                'proposer_status' => $proposal->proposer_status,
                'proposer_origin' => $proposal->proposer_origin,
                'status' => $proposal->status,
                'status_label' => $proposal->status_label,
                'reviewer_name' => $proposal->reviewer?->name,
                'reviewed_at_formatted' => $proposal->reviewed_at?->translatedFormat('d F Y, H:i').' WIB',
                'review_notes' => $proposal->review_notes,
                'event_id' => $proposal->event_id,
                'event_title' => $proposal->event?->title,
                'event_url' => $proposal->event_id && auth()->user()->isAdmin()
                    ? route('admin.events.show', $proposal->event_id)
                    : null,
                'created_at_formatted' => $proposal->created_at?->translatedFormat('d F Y, H:i').' WIB',
                'default_event_date' => $defaultEventDate,
                'composed_description' => $composedDescription,
                'can_edit' => $proposal->isPending() && ((int) $proposal->user_id === (int) auth()->id() || auth()->user()->canApproveEventProposal()),
                'can_delete' => auth()->user()->canDeleteEventProposal($proposal),
                'can_approve' => $proposal->isPending() && auth()->user()->canApproveEventProposal(),
            ],
        ]);
    }

    /**
     * Memperbarui usulan kegiatan selama masih berstatus menunggu.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $this->authorizeProposalAccess($request);

        $proposal = EventProposal::findOrFail($id);
        $user = auth()->user();

        if ((int) $proposal->user_id !== (int) $user->id && ! $user->canApproveEventProposal()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda hanya dapat mengubah usulan kegiatan milik Anda sendiri.',
            ], 403);
        }

        if (! $proposal->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Usulan kegiatan yang sudah ditinjau tidak dapat diubah lagi.',
            ], 422);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'objective' => ['required', 'string', 'max:2000'],
            'description' => ['required', 'string', 'max:30000'],
            'planned_date' => ['nullable', 'date'],
            'planned_schedule' => ['required', 'string', 'max:255'],
            'planned_location' => ['required', 'string', 'max:255'],
            'collaborating_parties' => ['nullable', 'string', 'max:2000'],
            'owner_key' => ['required', 'string', 'max:100'],
        ], [
            'planned_location.required' => 'Rencana tempat pelaksanaan wajib diisi.',
        ]);

        $sanitizedDescription = $this->sanitizeDescriptionHtml($validated['description']);
        if ($sanitizedDescription === null) {
            return response()->json([
                'success' => false,
                'message' => 'Deskripsi kegiatan wajib diisi.',
                'errors' => [
                    'description' => ['Deskripsi kegiatan wajib diisi.'],
                ],
            ], 422);
        }

        $ownerData = $this->resolveCategoryOwner($validated['owner_key']);

        $proposal->update(array_merge([
            'title' => trim($validated['title']),
            'objective' => trim($validated['objective']),
            'description' => $sanitizedDescription,
            'planned_date' => $validated['planned_date'] ?? null,
            'planned_schedule' => trim($validated['planned_schedule']),
            'planned_location' => trim($validated['planned_location']),
            'collaborating_parties' => ! empty($validated['collaborating_parties']) ? trim($validated['collaborating_parties']) : null,
        ], $ownerData));

        AuditLog::record(
            $user->id,
            'Ubah Usulan Kegiatan',
            "Memperbarui usulan kegiatan: {$proposal->title}"
        );

        return response()->json([
            'success' => true,
            'message' => 'Usulan kegiatan berhasil diperbarui.',
            'proposal' => $proposal->fresh(['section', 'workgroup']),
        ]);
    }

    /**
     * Menghapus usulan kegiatan.
     * - Super Admin & Admin PC ISNU dapat menghapus usulan kegiatan (status apapun).
     * - Pengusul & Ketua/Sekretaris PC ISNU dapat menghapus selama status masih menunggu.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->authorizeProposalAccess($request);

        $proposal = EventProposal::findOrFail($id);
        $user = auth()->user();

        if (! $user->canDeleteEventProposal($proposal)) {
            if (! $proposal->isPending() && ((int) $proposal->user_id === (int) $user->id || $user->canApproveEventProposal())) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usulan kegiatan yang sudah disetujui atau ditolak tidak dapat dihapus.',
                ], 422);
            }

            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berwenang menghapus usulan kegiatan ini.',
            ], 403);
        }

        $title = $proposal->title;
        $proposal->delete();

        AuditLog::record(
            $user->id,
            'Hapus Usulan Kegiatan',
            "Menghapus usulan kegiatan: {$title}"
        );

        return response()->json([
            'success' => true,
            'message' => 'Usulan kegiatan berhasil dihapus.',
        ]);
    }

    /**
     * Menyetujui usulan kegiatan dan memasukkannya sebagai Kegiatan Resmi ISNU
     * (khusus Ketua atau Sekretaris PC ISNU).
     */
    public function approveAndCreateEvent(Request $request, int $id): JsonResponse
    {
        $this->authorizeApproval($request);

        $proposal = EventProposal::with(['section', 'workgroup'])->findOrFail($id);

        if (! $proposal->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Usulan kegiatan ini sudah pernah ditinjau sebelumnya.',
            ], 422);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'owner_key' => ['nullable', 'string', 'max:100'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'description' => ['nullable', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'method' => ['required', 'in:daring,luring'],
            'meeting_link' => ['nullable', 'required_if:method,daring', 'url', 'max:500'],
            'event_date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'presence_start_at' => ['nullable', 'date'],
            'presence_end_at' => ['nullable', 'date', 'after_or_equal:presence_start_at'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'rsvp_enabled' => ['nullable', 'boolean'],
            'certificate_enabled' => ['nullable', 'boolean'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'title.required' => 'Judul kegiatan resmi wajib diisi.',
            'location.required' => 'Lokasi atau media pelaksanaan wajib diisi.',
            'meeting_link.required_if' => 'Link meeting wajib diisi untuk kegiatan daring.',
            'event_date.required' => 'Tanggal pelaksanaan wajib diisi.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'end_time.required' => 'Jam selesai wajib diisi.',
        ]);

        $ownerKey = trim((string) ($validated['owner_key'] ?? ''));
        if ($ownerKey !== '' && $ownerKey !== 'general') {
            $ownerData = $this->resolveCategoryOwner($ownerKey);
            $sectionId = $ownerData['section_id'];
            $workgroupId = $ownerData['workgroup_id'];
        } else {
            $sectionId = null;
            $workgroupId = null;
        }

        if (! empty($validated['program_id']) && $sectionId === null && $workgroupId === null) {
            $program = Program::find($validated['program_id']);
            $sectionId = $program?->section_id;
            $workgroupId = $program?->workgroup_id;
        }

        $eventDateStr = Carbon::parse($validated['event_date'])->format('Y-m-d');
        $presenceStartAt = ! empty($validated['presence_start_at'])
            ? Carbon::parse($validated['presence_start_at'])
            : Carbon::parse($eventDateStr.' '.trim($validated['start_time']));
        $presenceEndAt = ! empty($validated['presence_end_at'])
            ? Carbon::parse($validated['presence_end_at'])
            : Carbon::parse($eventDateStr.' '.trim($validated['end_time']));

        if ($presenceEndAt->lt($presenceStartAt)) {
            $presenceEndAt = $presenceStartAt->copy()->addHours(2);
        }

        $description = trim((string) ($validated['description'] ?? ''));
        if ($description === '') {
            $plainDescription = $this->htmlToReadablePlainText($proposal->description);
            $description = "Tujuan Kegiatan:\n{$proposal->objective}\n\nDeskripsi Kegiatan:\n{$plainDescription}";
            if (! empty($proposal->collaborating_parties)) {
                $description .= "\n\nPihak yang Diajak Kerjasama: {$proposal->collaborating_parties}";
            }
        }

        $user = auth()->user();

        $event = DB::transaction(function () use (
            $proposal,
            $validated,
            $sectionId,
            $workgroupId,
            $description,
            $presenceStartAt,
            $presenceEndAt,
            $request,
            $user
        ) {
            $event = Event::create([
                'title' => trim($validated['title']),
                'unique_code' => 'evt-'.Str::slug(substr($validated['title'], 0, 30)).'-'.Str::random(6),
                'description' => $description,
                'section_id' => $sectionId,
                'workgroup_id' => $workgroupId,
                'program_id' => $validated['program_id'] ?? null,
                'budget' => $validated['budget'] ?? null,
                'location' => trim($validated['location']),
                'method' => $validated['method'],
                'meeting_link' => $validated['method'] === 'daring' ? ($validated['meeting_link'] ?? null) : null,
                'event_date' => $validated['event_date'],
                'start_time' => trim($validated['start_time']),
                'end_time' => trim($validated['end_time']),
                'presence_start_at' => $presenceStartAt,
                'presence_end_at' => $presenceEndAt,
                'rsvp_enabled' => $request->has('rsvp_enabled') ? $request->boolean('rsvp_enabled') : true,
                'certificate_enabled' => $request->has('certificate_enabled') ? $request->boolean('certificate_enabled') : true,
                'status' => 'planned',
                'created_by' => $user->id,
            ]);

            $proposal->update([
                'status' => EventProposal::STATUS_DISETUJUI,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'review_notes' => ! empty($validated['review_notes']) ? trim($validated['review_notes']) : null,
                'event_id' => $event->id,
            ]);

            return $event;
        });

        AuditLog::record(
            $user->id,
            'Setujui Usulan Kegiatan',
            "Menyetujui usulan '{$proposal->title}' dari {$proposal->proposer_name} dan memasukkannya menjadi Kegiatan Resmi ISNU '{$event->title}'."
        );

        return response()->json([
            'success' => true,
            'message' => 'Usulan kegiatan berhasil disetujui dan resmi dimasukkan ke daftar Kegiatan ISNU.',
            'event_id' => $event->id,
            'event_url' => route('admin.events.show', $event->id),
        ]);
    }

    /**
     * Menolak usulan kegiatan disertai catatan (khusus Ketua atau Sekretaris PC ISNU).
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $this->authorizeApproval($request);

        $proposal = EventProposal::findOrFail($id);

        if (! $proposal->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Usulan kegiatan ini sudah pernah ditinjau sebelumnya.',
            ], 422);
        }

        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'max:1000'],
        ], [
            'review_notes.required' => 'Catatan / alasan penolakan wajib diisi.',
        ]);

        $user = auth()->user();

        $proposal->update([
            'status' => EventProposal::STATUS_DITOLAK,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'review_notes' => trim($validated['review_notes']),
        ]);

        AuditLog::record(
            $user->id,
            'Tolak Usulan Kegiatan',
            "Menolak usulan kegiatan '{$proposal->title}' dari {$proposal->proposer_name}."
        );

        return response()->json([
            'success' => true,
            'message' => 'Usulan kegiatan telah ditandai ditolak beserta catatan peninjauan.',
        ]);
    }
}
