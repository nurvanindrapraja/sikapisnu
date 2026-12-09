<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventPresence;
use App\Models\Letter;
use App\Models\Member;
use App\Models\Mwc;
use App\Models\Pac;
use App\Models\Position;
use App\Models\Section;
use App\Models\User;
use App\Services\EventCertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventCertificateTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitting_presence_auto_generates_certificate_and_downloads_pdf_with_pc_signers(): void
    {
        Storage::fake('public');

        // Minimal valid 1x1 transparent PNG for fake signatures & stamp
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        Storage::disk('public')->put('signatures/chair_pc.png', $tinyPng);
        Storage::disk('public')->put('signatures/sec_pc.png', $tinyPng);
        Storage::disk('public')->put('stamps/official_stamp.png', $tinyPng);

        $chairPc = $this->createOfficerUser('Ketua', 'Kota', null, null, 'H. Ketua PC ISNU', 'signatures/chair_pc.png');
        $secPc = $this->createOfficerUser('Sekretaris', 'Kota', null, null, 'Dr. Sekretaris PC ISNU', 'signatures/sec_pc.png');

        $sectionPc = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi Kaderisasi']);
        $event = Event::create([
            'title' => 'Seminar Nasional Intelektual NU',
            'unique_code' => 'evt-cert-pc-01',
            'section_id' => $sectionPc->id,
            'location' => 'Hotel Bumi Surabaya',
            'method' => 'luring',
            'event_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '15:00',
            'presence_start_at' => now()->subHour(),
            'presence_end_at' => now()->addHours(3),
            'certificate_enabled' => true,
            'status' => 'planned',
            'created_by' => $chairPc->id,
        ]);

        $expectedMonth = Letter::getRomanMonth((int) $event->event_date->format('n'));
        $expectedYear = $event->event_date->format('Y');

        // Submit presence #1 as guest while event is still ongoing
        $response = $this->post(route('event.presence.submit', $event->unique_code), [
            'name' => 'Ahmad Peserta Pertama',
            'phone' => '081234560001',
            'institution_or_pac' => 'Universitas Airlangga',
        ]);

        $response->assertRedirect(route('event.presence.show', $event->unique_code));
        $response->assertSessionHas('certificate_token');

        $presence1 = EventPresence::where('name', 'Ahmad Peserta Pertama')->firstOrFail();
        $this->assertEquals("001/SERT/PC-ISNU-SBY/{$expectedMonth}/{$expectedYear}", $presence1->certificate_number);
        $this->assertNotEmpty($presence1->certificate_token);
        $this->assertNotNull($presence1->certificate_issued_at);

        // Sebelum acara selesai: download PDF (publik maupun admin) HARUS ditolak (403)
        $this->get(route('event.certificate.download', $presence1->certificate_token))
            ->assertStatus(403);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.events.presences.certificate', [$event->id, $presence1->id]))
            ->assertStatus(403);

        // Submit presence #2 -> sequential certificate number 002
        auth()->logout();
        $this->post(route('event.presence.submit', $event->unique_code), [
            'name' => 'Siti Peserta Kedua',
            'phone' => '081234560002',
            'institution_or_pac' => 'UIN Sunan Ampel',
        ])->assertRedirect();

        $presence2 = EventPresence::where('name', 'Siti Peserta Kedua')->firstOrFail();
        $this->assertEquals("002/SERT/PC-ISNU-SBY/{$expectedMonth}/{$expectedYear}", $presence2->certificate_number);

        // Tandai acara sudah selesai (status = completed & event_date = 2026-12-03 untuk uji tanggal)
        $event->update([
            'status' => 'completed',
            'event_date' => '2026-12-03',
            'presence_end_at' => now()->subMinute(),
        ]);

        // Verify resolved organizer & signers & stamp data
        $service = app(EventCertificateService::class);
        $viewData = $service->buildViewData($presence1->fresh());
        $this->assertEquals('PC ISNU Kota Surabaya', $viewData['organizer_name']);
        $this->assertEquals('Ketua PC ISNU Kota Surabaya', $viewData['chairman_label']);
        $this->assertEquals('Sekretaris PC ISNU Kota Surabaya', $viewData['secretary_label']);
        $this->assertEquals('Ketua', $viewData['chairman_role_label']);
        $this->assertEquals('Sekretaris', $viewData['secretary_role_label']);
        $this->assertEquals('H. Ketua PC ISNU', $viewData['chairman_name']);
        $this->assertEquals('Dr. Sekretaris PC ISNU', $viewData['secretary_name']);
        $this->assertEquals('3 Desember 2026', $viewData['formattedEventDate']);
        $this->assertNotNull($viewData['chairman_signature_data_uri']);
        $this->assertNotNull($viewData['secretary_signature_data_uri']);
        $this->assertNotNull($viewData['stamp_data_uri']);

        // Pastikan template PDF menulis "Ketua" & "Sekretaris" di bawah nama dan menampilkan gambar TTD
        $renderedHtml = view('pdf.event_certificate', $viewData)->render();
        $this->assertStringContainsString('<div class="signer-name">H. Ketua PC ISNU</div>', $renderedHtml);
        $this->assertStringContainsString('<div class="signer-role">Ketua</div>', $renderedHtml);
        $this->assertStringContainsString('<div class="signer-name">Dr. Sekretaris PC ISNU</div>', $renderedHtml);
        $this->assertStringContainsString('<div class="signer-role">Sekretaris</div>', $renderedHtml);
        $this->assertStringNotContainsString('<div class="signer-role">Ketua PC ISNU Kota Surabaya</div>', $renderedHtml);
        $this->assertStringContainsString('alt="TTD Ketua"', $renderedHtml);
        $this->assertStringContainsString('alt="TTD Sekretaris"', $renderedHtml);

        // Pastikan fallback TTD dari profil Member tetap terbaca meskipun User::signature_path kosong
        $chairPc->update(['signature_path' => null]);
        $chairPc->member()->update(['signature_path' => 'signatures/chair_pc.png']);
        $fallbackViewData = $service->buildViewData($presence1->fresh());
        $this->assertNotNull($fallbackViewData['chairman_signature_data_uri']);

        // Setelah acara selesai: public PDF download works and returns real PDF content
        $pdfResp = $this->get(route('event.certificate.download', $presence1->certificate_token));
        $pdfResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfResp->getContent());

        // Guest dapat mencari & mengunduh sertifikat di halaman presensi setelah acara selesai
        $this->get(route('event.presence.show', ['code' => $event->unique_code, 'lookup' => '081234560001']))
            ->assertStatus(200)
            ->assertSee('Sertifikat Kehadiran Anda Tersedia')
            ->assertSee('Unduh Sertifikat (PDF)');

        // Public verification page works
        $this->get(route('event.certificate.verify', $presence1->certificate_token))
            ->assertStatus(200)
            ->assertSee('SERTIFIKAT TERVERIFIKASI ASLI')
            ->assertSee($presence1->certificate_number)
            ->assertSee('Ahmad Peserta Pertama')
            ->assertSee('Seminar Nasional Intelektual NU')
            ->assertSee('H. Ketua PC ISNU')
            ->assertSee('Dr. Sekretaris PC ISNU');

        // Admin PDF download & inline preview (?preview=1) work after event ended
        $adminPdfResp = $this->actingAs($admin)->get(route('admin.events.presences.certificate', [$event->id, $presence1->id]));
        $adminPdfResp->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $adminPdfResp->getContent());

        $adminPreviewResp = $this->actingAs($admin)->get(route('admin.events.presences.certificate', [$event->id, $presence1->id, 'preview' => 1]));
        $adminPreviewResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $adminPreviewResp->headers->get('content-type'));
        $this->assertStringContainsString('inline', (string) $adminPreviewResp->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $adminPreviewResp->getContent());
    }

    public function test_pac_event_certificate_uses_pac_ketua_sekretaris_and_pac_stamp(): void
    {
        Storage::fake('public');
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        Storage::disk('public')->put('signatures/chair_pac.png', $tinyPng);
        Storage::disk('public')->put('signatures/sec_pac.png', $tinyPng);
        Storage::disk('public')->put('stamps/pac/gayungan.png', $tinyPng);

        $mwc = Mwc::create(['code' => 'MWC-GYG', 'name' => 'MWC Gayungan', 'city' => 'Kota Surabaya']);
        $pac = Pac::create([
            'mwc_id' => $mwc->id,
            'code' => 'PAC-GAYUNGAN',
            'name' => 'PAC Gayungan',
            'kecamatan' => 'GAYUNGAN',
            'stamp_path' => 'stamps/pac/gayungan.png',
        ]);

        $this->createOfficerUser('Ketua', 'PAC ISNU', $pac->id, null, 'Ketua PAC Gayungan', 'signatures/chair_pac.png');
        $this->createOfficerUser('Sekretaris', 'PAC ISNU', $pac->id, null, 'Sekretaris PAC Gayungan', 'signatures/sec_pac.png');

        $sectionPac = Section::create(['level' => 'PAC ISNU', 'pac_id' => $pac->id, 'name' => 'Seksi Kemasyarakatan']);
        $event = Event::create([
            'title' => 'Halaqah Aswaja PAC Gayungan',
            'unique_code' => 'evt-cert-pac-01',
            'section_id' => $sectionPac->id,
            'location' => 'Aula MWC Gayungan',
            'method' => 'luring',
            'event_date' => '2026-12-10',
            'start_time' => '09:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->subHour(),
            'presence_end_at' => now()->addHours(2),
            'certificate_enabled' => true,
            'status' => 'planned',
        ]);

        $presence = EventPresence::create([
            'event_id' => $event->id,
            'name' => 'Peserta PAC Gayungan',
            'phone' => '081200009999',
            'institution_or_pac' => 'PAC ISNU Gayungan',
            'attended_at' => now(),
        ]);

        $service = app(EventCertificateService::class);
        $data = $service->buildViewData($presence);

        $this->assertTrue($data['is_pac']);
        $this->assertEquals('001/SERT/PAC-GAYUNGAN/XII/2026', $presence->fresh()->certificate_number);
        $this->assertEquals('Ketua PAC ISNU Gayungan', $data['chairman_label']);
        $this->assertEquals('Sekretaris PAC ISNU Gayungan', $data['secretary_label']);
        $this->assertEquals('Ketua PAC Gayungan', $data['chairman_name']);
        $this->assertEquals('Sekretaris PAC Gayungan', $data['secretary_name']);
        $this->assertNotNull($data['stamp_data_uri']);
    }

    public function test_admin_can_batch_generate_certificates_and_unauthorized_officer_gets_403(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sectionA = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi A']);
        $sectionB = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi B']);
        $wakilKetuaB = $this->createOfficerUser('Wakil Ketua', 'Kota', null, $sectionB->id, 'Wakil B');

        $event = Event::create([
            'title' => 'Workshop Kepenulisan',
            'unique_code' => 'evt-cert-batch',
            'section_id' => $sectionA->id,
            'location' => 'Surabaya',
            'method' => 'luring',
            'event_date' => '2026-12-03',
            'start_time' => '09:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->subHours(3),
            'presence_end_at' => now()->subHour(),
            'certificate_enabled' => false,
            'status' => 'completed',
        ]);

        $p1 = EventPresence::create([
            'event_id' => $event->id,
            'name' => 'Peserta Lama 1',
            'attended_at' => now()->subHours(2),
        ]);
        $p2 = EventPresence::create([
            'event_id' => $event->id,
            'name' => 'Peserta Lama 2',
            'attended_at' => now()->subHours(2),
        ]);

        // Unauthorized officer gets 403
        $this->actingAs($wakilKetuaB)
            ->post(route('admin.events.certificates.generate', $event->id))
            ->assertStatus(403);

        // Admin batch generates certificates for all attendees
        $this->actingAs($admin)
            ->post(route('admin.events.certificates.generate', $event->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($event->fresh()->certificate_enabled);
        $this->assertNotNull($p1->fresh()->certificate_number);
        $this->assertNotNull($p2->fresh()->certificate_number);
        $this->assertNotEquals($p1->fresh()->certificate_number, $p2->fresh()->certificate_number);
    }

    public function test_admin_ketua_and_sekretaris_can_preview_sample_certificate_from_event_detail(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $ketuaPc = $this->createOfficerUser('Ketua', 'Kota', null, null, 'Ketua PC Preview');
        $sekretarisPc = $this->createOfficerUser('Sekretaris', 'Kota', null, null, 'Sekretaris PC Preview');
        $bendaharaPc = $this->createOfficerUser('Bendahara', 'Kota', null, null, 'Bendahara PC Preview');

        $mwcA = Mwc::create(['name' => 'MWCNU Sukolilo', 'code' => 'MWC-SUKOLILO']);
        $mwcB = Mwc::create(['name' => 'MWCNU Rungkut', 'code' => 'MWC-RUNGKUT']);
        $pacA = Pac::create(['mwc_id' => $mwcA->id, 'name' => 'PAC ISNU Sukolilo', 'kecamatan' => 'Sukolilo', 'code' => 'PAC-SUKOLILO']);
        $pacB = Pac::create(['mwc_id' => $mwcB->id, 'name' => 'PAC ISNU Rungkut', 'kecamatan' => 'Rungkut', 'code' => 'PAC-RUNGKUT']);
        $ketuaPacA = $this->createOfficerUser('Ketua', 'PAC', $pacA->id, null, 'Ketua PAC Sukolilo');
        $sekretarisPacA = $this->createOfficerUser('Sekretaris', 'PAC', $pacA->id, null, 'Sekretaris PAC Sukolilo');
        $ketuaPacB = $this->createOfficerUser('Ketua', 'PAC', $pacB->id, null, 'Ketua PAC Rungkut');

        $sectionPc = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi Riset']);
        $sectionPacA = Section::create(['level' => 'PAC ISNU', 'pac_id' => $pacA->id, 'name' => 'Seksi Dakwah Sukolilo']);

        // Acara belum selesai & belum ada peserta presensi — preview tetap harus bisa dilihat
        $eventPc = Event::create([
            'title' => 'Workshop Preview Sertifikat PC',
            'unique_code' => 'evt-prev-pc-01',
            'section_id' => $sectionPc->id,
            'location' => 'Aula PCNU Surabaya',
            'method' => 'luring',
            'event_date' => now()->addDays(5)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '15:00',
            'presence_start_at' => now()->addDays(5),
            'presence_end_at' => now()->addDays(5)->addHours(4),
            'certificate_enabled' => true,
            'status' => 'planned',
            'created_by' => $admin->id,
        ]);

        $eventPacA = Event::create([
            'title' => 'Workshop Preview Sertifikat PAC Sukolilo',
            'unique_code' => 'evt-prev-paca-01',
            'section_id' => $sectionPacA->id,
            'location' => 'MWCNU Sukolilo',
            'method' => 'luring',
            'event_date' => now()->addDays(6)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->addDays(6),
            'presence_end_at' => now()->addDays(6)->addHours(3),
            'certificate_enabled' => true,
            'status' => 'planned',
            'created_by' => $ketuaPacA->id,
        ]);

        // Admin, Ketua PC, dan Sekretaris PC melihat tombol preview & dapat membuka PDF inline
        foreach ([$admin, $ketuaPc, $sekretarisPc] as $allowedUser) {
            $this->actingAs($allowedUser)
                ->get(route('admin.events.show', $eventPc->id))
                ->assertStatus(200)
                ->assertSee('Preview Contoh Sertifikat');

            $resp = $this->actingAs($allowedUser)
                ->get(route('admin.events.certificate.preview', $eventPc->id));

            $resp->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string) $resp->headers->get('content-type'));
            $this->assertStringContainsString('inline', (string) $resp->headers->get('content-disposition'));
            $this->assertStringStartsWith('%PDF-', $resp->getContent());
        }

        // Pastikan preview tidak membuat record presensi apa pun di database
        $this->assertEquals(0, EventPresence::where('event_id', $eventPc->id)->count());

        // Ketua & Sekretaris PAC Sukolilo dapat melihat preview kegiatan PAC Sukolilo, tapi ditolak untuk PC & PAC lain
        foreach ([$ketuaPacA, $sekretarisPacA] as $pacLeader) {
            $this->actingAs($pacLeader)
                ->get(route('admin.events.show', $eventPacA->id))
                ->assertStatus(200)
                ->assertSee('Preview Contoh Sertifikat');

            $resp = $this->actingAs($pacLeader)
                ->get(route('admin.events.certificate.preview', $eventPacA->id));
            $resp->assertStatus(200);
            $this->assertStringStartsWith('%PDF-', $resp->getContent());

            $this->actingAs($pacLeader)
                ->get(route('admin.events.certificate.preview', $eventPc->id))
                ->assertStatus(403);
        }

        $this->actingAs($ketuaPacB)
            ->get(route('admin.events.certificate.preview', $eventPacA->id))
            ->assertStatus(403);

        // Jabatan selain Admin/Ketua/Sekretaris (mis. Bendahara) tidak melihat tombol preview & ditolak (403)
        $this->actingAs($bendaharaPc)
            ->get(route('admin.events.show', $eventPc->id))
            ->assertStatus(200)
            ->assertDontSee('Preview Contoh Sertifikat');

        $this->actingAs($bendaharaPc)
            ->get(route('admin.events.certificate.preview', $eventPc->id))
            ->assertStatus(403);
    }

    protected function createOfficerUser(
        string $positionTitle,
        string $level,
        ?int $pacId = null,
        ?int $sectionId = null,
        string $fullName = 'Pengurus Test',
        ?string $signaturePath = null
    ): User {
        $user = User::factory()->create([
            'name' => $fullName,
            'role' => 'member',
            'signature_path' => $signaturePath,
        ]);

        $member = Member::create([
            'user_id' => $user->id,
            'member_number' => 'ISNU-'.fake()->numerify('######'),
            'nik' => '3578'.fake()->numerify('############'),
            'full_name' => $fullName,
            'birth_place' => 'Surabaya',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'address' => 'Jl. Ahmad Yani No. 1',
            'kelurahan' => 'Gayungan',
            'kecamatan' => 'Gayungan',
            'city' => 'Kota Surabaya',
            'occupation' => 'Pengurus',
            'phone' => '0812'.fake()->numerify('########'),
            'email' => $user->email,
            'membership_status' => 'pengurus',
            'pac_id' => $pacId,
        ]);

        Position::create([
            'member_id' => $member->id,
            'position_title' => $positionTitle,
            'level' => $level,
            'pac_id' => $pacId,
            'section_id' => $sectionId,
            'period' => '2026-2030',
            'is_active' => true,
        ]);

        return $user->fresh();
    }
}
