<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventProposal;
use App\Models\Member;
use App\Models\Mwc;
use App\Models\Pac;
use App\Models\Position;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventProposalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function createPcSection(string $name = 'Seksi PENDIDIKAN DAN KEBUDAYAAN'): Section
    {
        return Section::firstOrCreate([
            'level' => 'PC ISNU',
            'name' => $name,
        ], [
            'description' => 'Seksi PC ISNU Kota Surabaya',
        ]);
    }

    protected function createMemberForUser(User $user, array $overrides = []): Member
    {
        return Member::create(array_merge([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'nik' => '3578'.str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
            'member_number' => 'ISNU-SBY-26-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
            'email' => $user->email,
            'phone' => '0812345'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
            'occupation' => 'Dosen',
            'birth_place' => 'Surabaya',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'address' => 'Jl. Bubutan No. 2, Surabaya',
            'kelurahan' => 'Bubutan',
            'kecamatan' => 'Bubutan',
            'membership_status' => 'terverifikasi',
        ], $overrides));
    }

    protected function createPcOfficer(string $title, string $name): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'member',
            'is_active' => true,
        ]);

        $member = $this->createMemberForUser($user, [
            'full_name' => $name,
            'membership_status' => 'pengurus',
        ]);

        Position::create([
            'member_id' => $member->id,
            'position_title' => $title,
            'level' => 'PC ISNU',
            'period' => '2026-2030',
            'is_active' => true,
        ]);

        return $user->fresh(['member.activePosition']);
    }

    protected function createPacOfficer(string $title, string $name): User
    {
        $mwc = Mwc::first() ?? Mwc::create([
            'code' => 'MWC-RK',
            'name' => 'MWCNU Rungkut',
            'city' => 'Kota Surabaya',
        ]);
        $pac = Pac::first() ?? Pac::create([
            'mwc_id' => $mwc->id,
            'code' => 'PAC-RK',
            'name' => 'PAC ISNU Rungkut',
            'kecamatan' => 'Rungkut',
        ]);

        $user = User::factory()->create([
            'name' => $name,
            'role' => 'member',
            'is_active' => true,
        ]);

        $member = $this->createMemberForUser($user, [
            'full_name' => $name,
            'membership_status' => 'pengurus',
            'pac_id' => $pac->id,
        ]);

        Position::create([
            'member_id' => $member->id,
            'position_title' => $title,
            'level' => 'PAC ISNU',
            'pac_id' => $pac->id,
            'period' => '2026-2030',
            'is_active' => true,
        ]);

        return $user->fresh(['member.activePosition']);
    }

    public function test_verified_member_can_submit_edit_and_delete_event_proposal_with_recorded_identity(): void
    {
        $memberUser = User::factory()->create([
            'name' => 'Ahmad Fauzi, M.Pd.',
            'role' => 'member',
            'is_active' => true,
        ]);
        $member = $this->createMemberForUser($memberUser, [
            'full_name' => 'Ahmad Fauzi, M.Pd.',
            'membership_status' => 'terverifikasi',
            'kecamatan' => 'Rungkut',
        ]);

        $section = $this->createPcSection();

        $indexRes = $this->actingAs($memberUser)->get(route('member.event_proposals.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Usulan Kegiatan ISNU');
        $indexRes->assertSee('Ahmad Fauzi, M.Pd.');

        $rawDescriptionHtml = '<p><strong>Pelatihan Intensif</strong> penulisan jurnal bereputasi.</p>'
            .'<ul><li>Teknik submit SINTA</li><li>Pendampingan Scopus</li></ul>'
            .'<script>alert("xss")</script><a href="javascript:alert(1)" onclick="hack()">Panduan</a>';

        $storeRes = $this->actingAs($memberUser)->postJson(route('member.event_proposals.store'), [
            'title' => 'Workshop Penulisan Jurnal Bereputasi',
            'objective' => 'Meningkatkan kapasitas publikasi ilmiah kader ISNU Surabaya.',
            'description' => $rawDescriptionHtml,
            'planned_date' => '2027-02-15',
            'planned_schedule' => 'Sabtu, 09.00 - 15.00 WIB',
            'planned_location' => 'Aula PCNU Kota Surabaya',
            'collaborating_parties' => 'LPPM UNAIR & UINSA Surabaya',
            'owner_key' => 'section:'.$section->id,
        ]);

        $storeRes->assertStatus(200);
        $storeRes->assertJson(['success' => true]);

        $proposal = EventProposal::where('title', 'Workshop Penulisan Jurnal Bereputasi')->firstOrFail();
        $this->assertSame($memberUser->id, $proposal->user_id);
        $this->assertSame($member->id, $proposal->member_id);
        $this->assertSame('Ahmad Fauzi, M.Pd.', $proposal->proposer_name);
        $this->assertSame($member->member_number, $proposal->proposer_member_number);
        $this->assertSame($member->nik, $proposal->proposer_nik);
        $this->assertSame($member->phone, $proposal->proposer_phone);
        $this->assertSame('Anggota Terverifikasi', $proposal->proposer_status);
        $this->assertSame('Aula PCNU Kota Surabaya', $proposal->planned_location);
        $this->assertSame('LPPM UNAIR & UINSA Surabaya', $proposal->collaborating_parties);
        $this->assertStringContainsString('<strong>Pelatihan Intensif</strong>', $proposal->description);
        $this->assertStringContainsString('<ul><li>Teknik submit SINTA</li><li>Pendampingan Scopus</li></ul>', $proposal->description);
        $this->assertStringNotContainsString('<script', $proposal->description);
        $this->assertStringNotContainsString('onclick', $proposal->description);
        $this->assertStringNotContainsString('javascript:', $proposal->description);
        $this->assertSame($section->id, $proposal->section_id);
        $this->assertSame(EventProposal::STATUS_MENUNGGU, $proposal->status);

        // Endpoint show JSON mengembalikan planned_location, collaborating_parties, dan composed_description bersih
        $showRes = $this->actingAs($memberUser)->getJson(route('member.event_proposals.show', $proposal->id));
        $showRes->assertStatus(200);
        $showRes->assertJsonPath('proposal.planned_location', 'Aula PCNU Kota Surabaya');
        $showRes->assertJsonPath('proposal.collaborating_parties', 'LPPM UNAIR & UINSA Surabaya');
        $showRes->assertJsonPath('proposal.description_is_html', true);
        $this->assertStringNotContainsString('<strong>', (string) $showRes->json('proposal.composed_description'));
        $this->assertStringContainsString('LPPM UNAIR & UINSA Surabaya', (string) $showRes->json('proposal.composed_description'));

        // Pengusul dapat mengubah usulan selama status masih menunggu (pihak kerjasama opsional boleh dikosongkan)
        $updateRes = $this->actingAs($memberUser)->putJson(route('member.event_proposals.update', $proposal->id), [
            'title' => 'Workshop Penulisan Jurnal Internasional',
            'objective' => 'Meningkatkan publikasi Scopus kader ISNU.',
            'description' => '<p><em>Pendampingan penulisan artikel</em> hingga siap submit.</p>',
            'planned_date' => '2027-02-20',
            'planned_schedule' => 'Sabtu, 08.30 - 15.00 WIB via Hybrid',
            'planned_location' => 'Gedung Pascasarjana UINSA',
            'collaborating_parties' => '',
            'owner_key' => 'section:'.$section->id,
        ]);
        $updateRes->assertStatus(200);
        $proposal->refresh();
        $this->assertSame('Workshop Penulisan Jurnal Internasional', $proposal->title);
        $this->assertSame('Gedung Pascasarjana UINSA', $proposal->planned_location);
        $this->assertNull($proposal->collaborating_parties);
        $this->assertStringContainsString('<em>Pendampingan penulisan artikel</em>', $proposal->description);

        // Pengusul dapat menghapus usulan selama status masih menunggu
        $deleteRes = $this->actingAs($memberUser)->deleteJson(route('member.event_proposals.destroy', $proposal->id));
        $deleteRes->assertStatus(200);
        $this->assertDatabaseMissing('event_proposals', ['id' => $proposal->id]);
    }

    public function test_unverified_member_cannot_access_event_proposals(): void
    {
        $unverifiedUser = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $this->createMemberForUser($unverifiedUser, ['membership_status' => 'menunggu_verifikasi']);

        $this->actingAs($unverifiedUser)
            ->get(route('member.event_proposals.index'))
            ->assertStatus(403);

        $this->actingAs($unverifiedUser)
            ->postJson(route('member.event_proposals.store'), [
                'title' => 'Usulan Tidak Sah',
                'objective' => 'Test',
                'description' => 'Test',
                'planned_schedule' => 'Besok',
                'owner_key' => 'general',
            ])
            ->assertStatus(403);
    }

    public function test_only_ketua_or_sekretaris_pc_isnu_can_approve_and_convert_proposal_into_official_event(): void
    {
        $ketuaPc = $this->createPcOfficer('Ketua', 'Ketua PC ISNU Test');
        $sekretarisPc = $this->createPcOfficer('Sekretaris', 'Sekretaris PC ISNU Test');
        $ketuaPac = $this->createPacOfficer('Ketua', 'Ketua PAC ISNU Test');
        $wakilKetuaPc = $this->createPcOfficer('Wakil Ketua', 'Wakil Ketua PC Test');
        $adminKota = User::factory()->create(['name' => 'Admin Kota', 'role' => 'admin_kota', 'is_active' => true]);

        $section = $this->createPcSection();

        // Pengurus PAC mengajukan usulan kegiatan melalui area admin
        $createRes = $this->actingAs($ketuaPac)->postJson(route('admin.event_proposals.store'), [
            'title' => 'Halaqah Kebangsaan & Riset Ekonomi Umat',
            'objective' => 'Merumuskan rekomendasi pemberdayaan UMKM berbasis riset kader.',
            'description' => '<p>Diskusi panel menghadirkan akademisi, pelaku usaha, dan pengurus PC/PAC ISNU.</p>',
            'planned_date' => '2027-03-10',
            'planned_schedule' => 'Rabu, 13.00 - 17.00 WIB',
            'planned_location' => 'Gedung PCNU Surabaya',
            'collaborating_parties' => 'Bank Syariah Indonesia & Pemkot Surabaya',
            'owner_key' => 'section:'.$section->id,
        ]);
        $createRes->assertStatus(200);

        $proposal = EventProposal::where('title', 'Halaqah Kebangsaan & Riset Ekonomi Umat')->firstOrFail();
        $this->assertStringContainsString('Pengurus (Ketua -', $proposal->proposer_status);

        $approvePayload = [
            'title' => 'Halaqah Kebangsaan & Riset Ekonomi Umat PC ISNU',
            'owner_key' => 'section:'.$section->id,
            'description' => 'Kegiatan resmi hasil usulan kader mengenai pemberdayaan UMKM berbasis riset.',
            'location' => 'Aula PCNU Kota Surabaya',
            'method' => 'luring',
            'event_date' => '2027-03-10',
            'start_time' => '13:00',
            'end_time' => '17:00',
            'budget' => 5000000,
            'rsvp_enabled' => true,
            'certificate_enabled' => true,
            'review_notes' => 'Disetujui masuk agenda resmi triwulan I PC ISNU.',
        ];

        // Ketua PAC, Wakil Ketua PC, dan Admin tanpa jabatan Ketua/Sekretaris PC TIDAK boleh menyetujui
        $this->actingAs($ketuaPac)
            ->postJson(route('admin.event_proposals.approve', $proposal->id), $approvePayload)
            ->assertStatus(403);

        $this->actingAs($wakilKetuaPc)
            ->postJson(route('admin.event_proposals.approve', $proposal->id), $approvePayload)
            ->assertStatus(403);

        $this->actingAs($adminKota)
            ->postJson(route('admin.event_proposals.approve', $proposal->id), $approvePayload)
            ->assertStatus(403);

        // Ketua PC ISNU menyetujui dan memasukkan sebagai kegiatan resmi ISNU
        $approveRes = $this->actingAs($ketuaPc)
            ->postJson(route('admin.event_proposals.approve', $proposal->id), $approvePayload);

        $approveRes->assertStatus(200);
        $approveRes->assertJson(['success' => true]);

        $proposal->refresh();
        $this->assertSame(EventProposal::STATUS_DISETUJUI, $proposal->status);
        $this->assertSame($ketuaPc->id, $proposal->reviewed_by);
        $this->assertNotNull($proposal->reviewed_at);
        $this->assertNotNull($proposal->event_id);
        $this->assertSame('Disetujui masuk agenda resmi triwulan I PC ISNU.', $proposal->review_notes);

        $officialEvent = Event::findOrFail($proposal->event_id);
        $this->assertSame('Halaqah Kebangsaan & Riset Ekonomi Umat PC ISNU', $officialEvent->title);
        $this->assertSame($section->id, $officialEvent->section_id);
        $this->assertSame('planned', $officialEvent->status);
        $this->assertSame($ketuaPc->id, $officialEvent->created_by);
        $this->assertNotEmpty($officialEvent->unique_code);

        // Setelah disetujui, tidak bisa diubah oleh pengusul maupun disetujui ulang
        $this->actingAs($ketuaPac)
            ->putJson(route('admin.event_proposals.update', $proposal->id), [
                'title' => 'Coba Ubah',
                'objective' => 'Test',
                'description' => '<p>Test</p>',
                'planned_schedule' => 'Test',
                'planned_location' => 'Surabaya',
                'owner_key' => 'general',
            ])
            ->assertStatus(422);

        $this->actingAs($sekretarisPc)
            ->postJson(route('admin.event_proposals.approve', $proposal->id), $approvePayload)
            ->assertStatus(422);

        // Sekretaris PC ISNU dapat menolak usulan lain disertai catatan
        $secondProposal = EventProposal::create([
            'title' => 'Seminar Teknologi Cloud',
            'objective' => 'Edukasi cloud computing.',
            'description' => 'Pengenalan infrastruktur cloud untuk madrasah.',
            'planned_schedule' => 'April 2027',
            'category_label' => 'Umum / Lintas Bidang PC ISNU',
            'user_id' => $ketuaPac->id,
            'member_id' => $ketuaPac->member->id,
            'proposer_name' => $ketuaPac->name,
            'proposer_status' => 'Pengurus (Ketua - PAC ISNU)',
            'status' => EventProposal::STATUS_MENUNGGU,
        ]);

        $rejectRes = $this->actingAs($sekretarisPc)
            ->postJson(route('admin.event_proposals.reject', $secondProposal->id), [
                'review_notes' => 'Mohon digabung dengan agenda Seksi Sains, Teknologi, dan Riset semester II.',
            ]);

        $rejectRes->assertStatus(200);
        $secondProposal->refresh();
        $this->assertSame(EventProposal::STATUS_DITOLAK, $secondProposal->status);
        $this->assertSame($sekretarisPc->id, $secondProposal->reviewed_by);
        $this->assertStringContainsString('Seksi Sains, Teknologi, dan Riset', (string) $secondProposal->review_notes);

        // Sekretaris PC ISNU juga dapat menyetujui & memasukkan usulan ke Kegiatan Resmi ISNU
        $thirdProposal = EventProposal::create([
            'title' => 'Pelatihan Kaderisasi Digital',
            'objective' => 'Optimalisasi digitalisasi kader.',
            'description' => 'Pelatihan pengelolaan media dan data kader PC/PAC.',
            'planned_date' => '2027-04-20',
            'planned_schedule' => 'Selasa, 19.30 - 21.30 WIB via Zoom',
            'section_id' => $section->id,
            'category_label' => $section->name,
            'user_id' => $ketuaPac->id,
            'member_id' => $ketuaPac->member->id,
            'proposer_name' => $ketuaPac->name,
            'proposer_status' => 'Pengurus (Ketua - PAC ISNU)',
            'status' => EventProposal::STATUS_MENUNGGU,
        ]);

        $sekApproveRes = $this->actingAs($sekretarisPc)
            ->postJson(route('admin.event_proposals.approve', $thirdProposal->id), [
                'title' => 'Pelatihan Kaderisasi Digital PC ISNU',
                'owner_key' => 'section:'.$section->id,
                'location' => 'Zoom Meeting',
                'method' => 'daring',
                'meeting_link' => 'https://zoom.us/j/1234567890',
                'event_date' => '2027-04-20',
                'start_time' => '19:30',
                'end_time' => '21:30',
                'review_notes' => 'Disetujui oleh Sekretaris PC ISNU.',
            ]);

        $sekApproveRes->assertStatus(200);
        $thirdProposal->refresh();
        $this->assertSame(EventProposal::STATUS_DISETUJUI, $thirdProposal->status);
        $this->assertSame($sekretarisPc->id, $thirdProposal->reviewed_by);
        $this->assertNotNull($thirdProposal->event_id);
        $this->assertSame('daring', Event::findOrFail($thirdProposal->event_id)->method);

        // Filter AJAX pada halaman admin usulan kegiatan
        $ajaxRes = $this->actingAs($ketuaPc)
            ->getJson(route('admin.event_proposals.index', ['search' => 'Halaqah']), ['X-Requested-With' => 'XMLHttpRequest']);
        $ajaxRes->assertStatus(200);
        $ajaxRes->assertJson(['success' => true]);
        $this->assertStringContainsString('Halaqah Kebangsaan', (string) $ajaxRes->json('html'));
    }

    public function test_superadmin_and_admin_pc_isnu_can_delete_any_event_proposal(): void
    {
        $superAdmin = User::factory()->create(['name' => 'Super Admin', 'role' => 'super_admin', 'is_active' => true]);
        $adminPc = User::factory()->create(['name' => 'Admin PC ISNU', 'role' => 'admin_kota', 'is_active' => true]);
        $memberUser = User::factory()->create(['name' => 'Anggota Pengusul', 'role' => 'member', 'is_active' => true]);
        $member = $this->createMemberForUser($memberUser, ['membership_status' => 'terverifikasi']);
        $otherOfficer = $this->createPacOfficer('Ketua', 'Ketua PAC Lain');

        $pendingProposal = EventProposal::create([
            'title' => 'Usulan Pending Untuk Dihapus Admin PC',
            'objective' => 'Tujuan uji',
            'description' => '<p>Deskripsi uji</p>',
            'planned_schedule' => 'Mei 2027',
            'planned_location' => 'Surabaya',
            'category_label' => 'Umum / Lintas Bidang PC ISNU',
            'user_id' => $memberUser->id,
            'member_id' => $member->id,
            'proposer_name' => $member->full_name,
            'proposer_status' => 'Anggota Terverifikasi',
            'status' => EventProposal::STATUS_MENUNGGU,
        ]);

        $approvedProposal = EventProposal::create([
            'title' => 'Usulan Disetujui Untuk Dihapus Super Admin',
            'objective' => 'Tujuan uji',
            'description' => '<p>Deskripsi uji</p>',
            'planned_schedule' => 'Juni 2027',
            'planned_location' => 'Surabaya',
            'category_label' => 'Umum / Lintas Bidang PC ISNU',
            'user_id' => $memberUser->id,
            'member_id' => $member->id,
            'proposer_name' => $member->full_name,
            'proposer_status' => 'Anggota Terverifikasi',
            'status' => EventProposal::STATUS_DISETUJUI,
        ]);

        // Pengurus lain tidak berhak menghapus usulan orang lain
        $this->actingAs($otherOfficer)
            ->deleteJson(route('admin.event_proposals.destroy', $pendingProposal->id))
            ->assertStatus(403);

        // Pengusul sendiri tidak berhak menghapus usulan yang sudah disetujui
        $this->actingAs($memberUser)
            ->deleteJson(route('member.event_proposals.destroy', $approvedProposal->id))
            ->assertStatus(422);

        // Admin PC ISNU (admin_kota) melihat tombol hapus dan dapat menghapus usulan
        $adminListRes = $this->actingAs($adminPc)->get(route('admin.event_proposals.index'));
        $adminListRes->assertStatus(200);
        $adminListRes->assertSee('btn-delete-proposal');

        $this->actingAs($adminPc)
            ->deleteJson(route('admin.event_proposals.destroy', $pendingProposal->id))
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertDatabaseMissing('event_proposals', ['id' => $pendingProposal->id]);

        // Super Admin dapat menghapus usulan kegiatan (termasuk yang sudah berstatus disetujui)
        $this->actingAs($superAdmin)
            ->deleteJson(route('admin.event_proposals.destroy', $approvedProposal->id))
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertDatabaseMissing('event_proposals', ['id' => $approvedProposal->id]);
    }
}
