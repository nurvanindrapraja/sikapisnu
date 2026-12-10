<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventPresence;
use App\Models\EventRsvp;
use App\Models\Member;
use App\Models\Mwc;
use App\Models\Pac;
use App\Models\Position;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventMediaAndRsvpTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_event_generates_rsvp_link_and_returns_it_in_json_response(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('admin.events.store'), [
            'title' => 'Rapat Kerja PC ISNU Surabaya 2026',
            'description' => 'Rapat kerja tahunan pengurus',
            'location' => 'Gedung PCNU Surabaya',
            'method' => 'luring',
            'event_date' => now()->addDays(5)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '15:00',
            'presence_start_at' => now()->addDays(5)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'presence_end_at' => now()->addDays(5)->setTime(15, 0)->format('Y-m-d\TH:i'),
            'rsvp_enabled' => '1',
            'rsvp_deadline_at' => now()->addDays(4)->setTime(20, 0)->format('Y-m-d\TH:i'),
            'status' => 'planned',
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment([
                'success' => true,
                'rsvp_enabled' => true,
            ]);

        $event = Event::where('title', 'Rapat Kerja PC ISNU Surabaya 2026')->firstOrFail();
        $this->assertTrue($event->rsvp_enabled);
        $this->assertNotNull($event->rsvp_deadline_at);

        $expectedRsvpUrl = route('event.rsvp.show', $event->unique_code);
        $response->assertJsonFragment(['rsvp_url' => $expectedRsvpUrl]);

        // Public RSVP page should be accessible
        $this->get($expectedRsvpUrl)
            ->assertStatus(200)
            ->assertSee('Rapat Kerja PC ISNU Surabaya 2026')
            ->assertSee('KONFIRMASI KEHADIRAN (RSVP)');
    }

    public function test_guest_and_member_can_submit_and_update_rsvp_and_admin_sees_estimate(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $memberUser = $this->createMemberUser('Dr. Ahmad Fauzi', '081234567801');

        $event = Event::create([
            'title' => 'Seminar Kebangsaan ISNU',
            'unique_code' => 'evt-seminar-rsvp-01',
            'location' => 'Hotel Bumi Surabaya',
            'method' => 'luring',
            'event_date' => now()->addDays(3)->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->addDays(3)->setTime(8, 0),
            'presence_end_at' => now()->addDays(3)->setTime(12, 0),
            'rsvp_enabled' => true,
            'rsvp_deadline_at' => now()->addDays(2),
            'status' => 'planned',
            'created_by' => $admin->id,
        ]);

        // Guest confirms "hadir"
        $this->post(route('event.rsvp.submit', $event->unique_code), [
            'name' => 'Tamu Undangan',
            'attendance_status' => EventRsvp::STATUS_HADIR,
            'phone' => '081299990001',
            'institution_or_pac' => 'PCNU Surabaya',
            'notes' => 'InsyaAllah hadir tepat waktu',
        ])->assertRedirect(route('event.rsvp.show', $event->unique_code));

        // Authenticated member confirms "ragu", then updates to "hadir" (should update, not duplicate)
        $this->actingAs($memberUser)->post(route('event.rsvp.submit', $event->unique_code), [
            'name' => 'Dr. Ahmad Fauzi',
            'attendance_status' => EventRsvp::STATUS_RAGU,
            'phone' => '081234567801',
            'institution_or_pac' => 'PAC ISNU Gayungan',
        ])->assertRedirect(route('event.rsvp.show', $event->unique_code));

        $this->actingAs($memberUser)->post(route('event.rsvp.submit', $event->unique_code), [
            'name' => 'Dr. Ahmad Fauzi',
            'attendance_status' => EventRsvp::STATUS_HADIR,
            'phone' => '081234567801',
            'institution_or_pac' => 'PAC ISNU Gayungan',
        ])->assertRedirect(route('event.rsvp.show', $event->unique_code));

        // Another guest confirms "tidak_hadir"
        auth()->logout();
        $this->post(route('event.rsvp.submit', $event->unique_code), [
            'name' => 'Budi Santoso',
            'attendance_status' => EventRsvp::STATUS_TIDAK_HADIR,
            'phone' => '081299990002',
            'institution_or_pac' => 'PAC ISNU Wonokromo',
            'notes' => 'Sedang dinas luar kota',
        ])->assertRedirect(route('event.rsvp.show', $event->unique_code));

        $this->assertEquals(3, EventRsvp::where('event_id', $event->id)->count());
        $this->assertEquals(2, $event->attendingRsvps()->count());

        // Admin show page renders counts and respondents
        $this->actingAs($admin)->get(route('admin.events.show', $event->id))
            ->assertStatus(200)
            ->assertSee('Estimasi Jumlah Peserta')
            ->assertSee('Akan Hadir: 2')
            ->assertSee('Tidak Hadir: 1')
            ->assertSee('Tamu Undangan')
            ->assertSee('Dr. Ahmad Fauzi')
            ->assertSee('Budi Santoso');

        // Admin index page renders estimated attendees badge
        $this->actingAs($admin)->get(route('admin.events.index'))
            ->assertStatus(200)
            ->assertSee('Estimasi: 2');
    }

    public function test_rsvp_submission_is_rejected_when_deadline_passed_or_disabled(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $expiredEvent = Event::create([
            'title' => 'Event Lewat Batas RSVP',
            'unique_code' => 'evt-rsvp-expired',
            'location' => 'Surabaya',
            'method' => 'luring',
            'event_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->addDays(2),
            'presence_end_at' => now()->addDays(2)->addHours(4),
            'rsvp_enabled' => true,
            'rsvp_deadline_at' => now()->subHour(),
            'status' => 'planned',
            'created_by' => $admin->id,
        ]);

        $this->post(route('event.rsvp.submit', $expiredEvent->unique_code), [
            'name' => 'Peserta Telat',
            'attendance_status' => EventRsvp::STATUS_HADIR,
            'phone' => '081200001111',
            'institution_or_pac' => 'Umum',
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('event_rsvps', 0);

        $disabledEvent = Event::create([
            'title' => 'Event RSVP Nonaktif',
            'unique_code' => 'evt-rsvp-disabled',
            'location' => 'Surabaya',
            'method' => 'luring',
            'event_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->addDays(2),
            'presence_end_at' => now()->addDays(2)->addHours(4),
            'rsvp_enabled' => false,
            'status' => 'planned',
            'created_by' => $admin->id,
        ]);

        $this->get(route('event.rsvp.show', $disabledEvent->unique_code))
            ->assertStatus(200)
            ->assertSee('Konfirmasi Kehadiran Ditutup');
    }

    public function test_authorized_user_can_add_multiple_online_media_links_and_delete_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $section = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi Media']);

        $event = Event::create([
            'title' => 'Harlah ISNU ke-27 Surabaya',
            'unique_code' => 'evt-harlah-27-media',
            'section_id' => $section->id,
            'location' => 'Surabaya',
            'method' => 'luring',
            'event_date' => now()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->subHour(),
            'presence_end_at' => now()->addHours(2),
            'status' => 'completed',
            'created_by' => $admin->id,
        ]);

        // Add multiple online media links at once (one with media_name, one auto-derived from URL host)
        $response = $this->actingAs($admin)->post(route('admin.events.media_links.store', $event->id), [
            'media_links' => [
                [
                    'media_name' => 'NU Online',
                    'title' => 'PC ISNU Surabaya Gelar Harlah ke-27',
                    'url' => 'https://www.nu.or.id/daerah/harlah-isnu-surabaya',
                ],
                [
                    'media_name' => '',
                    'title' => 'Sinergi Cendekiawan NU di Surabaya',
                    'url' => 'https://jatim.detik.com/berita/harlah-isnu-27',
                ],
            ],
        ]);

        $response->assertRedirect()->assertSessionHas('success');

        $event->refresh();
        $this->assertCount(2, $event->media_links);
        $this->assertEquals('NU Online', $event->media_links[0]['media_name']);
        $this->assertEquals('jatim.detik.com', $event->media_links[1]['media_name']);

        // Show page displays both media links
        $this->actingAs($admin)->get(route('admin.events.show', $event->id))
            ->assertStatus(200)
            ->assertSee('NU Online')
            ->assertSee('https://www.nu.or.id/daerah/harlah-isnu-surabaya')
            ->assertSee('jatim.detik.com')
            ->assertSee('https://jatim.detik.com/berita/harlah-isnu-27');

        // Delete first media link
        $this->actingAs($admin)->delete(route('admin.events.media_links.destroy', [$event->id, 0]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $event->refresh();
        $this->assertCount(1, $event->media_links);
        $this->assertEquals('https://jatim.detik.com/berita/harlah-isnu-27', $event->media_links[0]['url']);
    }

    public function test_event_detail_supports_name_search_and_pdf_export_for_rsvps_and_presences(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mwcA = Mwc::create(['name' => 'MWCNU Rungkut', 'code' => 'MWC-RUNGKUT']);
        $mwcB = Mwc::create(['name' => 'MWCNU Sukolilo', 'code' => 'MWC-SUKOLILO']);
        $pacA = Pac::create(['mwc_id' => $mwcA->id, 'name' => 'PAC ISNU Rungkut', 'kecamatan' => 'Rungkut', 'code' => 'PAC-RUNGKUT']);
        $pacB = Pac::create(['mwc_id' => $mwcB->id, 'name' => 'PAC ISNU Sukolilo', 'kecamatan' => 'Sukolilo', 'code' => 'PAC-SUKOLILO']);

        $sectionPacA = Section::create(['level' => 'PAC ISNU', 'pac_id' => $pacA->id, 'name' => 'Seksi Dakwah Rungkut']);

        $event = Event::create([
            'title' => 'Sarasehan Kader Rungkut',
            'unique_code' => 'evt-search-export-01',
            'section_id' => $sectionPacA->id,
            'location' => 'Aula MWCNU Rungkut',
            'method' => 'luring',
            'event_date' => now()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->subHour(),
            'presence_end_at' => now()->addHours(2),
            'status' => 'completed',
            'created_by' => $admin->id,
        ]);

        EventRsvp::create([
            'event_id' => $event->id,
            'name' => 'Ahmad Fulan RSVP',
            'phone' => '081200001111',
            'institution_or_pac' => 'PAC ISNU Rungkut',
            'attendance_status' => EventRsvp::STATUS_HADIR,
            'confirmed_at' => now()->subMinutes(10),
        ]);
        EventRsvp::create([
            'event_id' => $event->id,
            'name' => 'Siti Aminah RSVP',
            'phone' => '081200002222',
            'institution_or_pac' => 'Universitas Airlangga',
            'attendance_status' => EventRsvp::STATUS_RAGU,
            'confirmed_at' => now()->subMinutes(5),
        ]);

        EventPresence::create([
            'event_id' => $event->id,
            'name' => 'Budi Santoso Hadir',
            'phone' => '081200003333',
            'institution_or_pac' => 'PC ISNU Kota Surabaya',
            'attended_at' => now()->subMinutes(8),
            'certificate_number' => '001/SERT/PAC-RUNGKUT/XII/2026',
        ]);
        EventPresence::create([
            'event_id' => $event->id,
            'name' => 'Dewi Kartika Hadir',
            'phone' => '081200004444',
            'institution_or_pac' => 'UIN Sunan Ampel',
            'attended_at' => now()->subMinutes(3),
            'certificate_number' => '002/SERT/PAC-RUNGKUT/XII/2026',
        ]);

        // Pencarian nama pada tabel RSVP tidak menghilangkan data tabel Presensi + cek progress bar & tombol mobile icon
        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'rsvp_search' => 'Ahmad']))
            ->assertStatus(200)
            ->assertSee('Ahmad Fulan RSVP')
            ->assertDontSee('Siti Aminah RSVP')
            ->assertSee('Budi Santoso Hadir')
            ->assertSee('Dewi Kartika Hadir')
            ->assertSee('Export PDF')
            ->assertSee('rsvpSearchProgress')
            ->assertSee('presenceSearchProgress')
            ->assertSee('<span class="d-none d-md-inline ms-1">Edit Kegiatan</span>', false)
            ->assertDontSee('>Cari</button>', false);

        // Live AJAX search pada tabel RSVP (mengembalikan partial tabel RSVP saja)
        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'ajax_section' => 'rsvps', 'rsvp_search' => 'Ahmad']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(200)
            ->assertSee('Ahmad Fulan RSVP')
            ->assertDontSee('Siti Aminah RSVP')
            ->assertDontSee('Budi Santoso Hadir');

        // Live AJAX search pada tabel Presensi (mengembalikan partial tabel Presensi saja)
        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'ajax_section' => 'presences', 'presence_search' => 'Dewi']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(200)
            ->assertSee('Dewi Kartika Hadir')
            ->assertDontSee('Budi Santoso Hadir')
            ->assertDontSee('Ahmad Fulan RSVP');

        // Pencarian berdasarkan No. HP pada tabel RSVP & Presensi
        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'ajax_section' => 'rsvps', 'rsvp_search' => '081200002222']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(200)
            ->assertSee('Siti Aminah RSVP')
            ->assertDontSee('Ahmad Fulan RSVP');

        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'ajax_section' => 'presences', 'presence_search' => '081200003333']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(200)
            ->assertSee('Budi Santoso Hadir')
            ->assertDontSee('Dewi Kartika Hadir');

        // Pengurutan kolom via AJAX (asc & desc) pada tabel RSVP & Presensi
        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'ajax_section' => 'rsvps', 'rsvp_sort' => 'name', 'rsvp_dir' => 'asc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(200)
            ->assertSeeInOrder(['Ahmad Fulan RSVP', 'Siti Aminah RSVP']);

        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'ajax_section' => 'rsvps', 'rsvp_sort' => 'name', 'rsvp_dir' => 'desc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(200)
            ->assertSeeInOrder(['Siti Aminah RSVP', 'Ahmad Fulan RSVP']);

        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'ajax_section' => 'presences', 'presence_sort' => 'name', 'presence_dir' => 'asc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(200)
            ->assertSeeInOrder(['Budi Santoso Hadir', 'Dewi Kartika Hadir']);

        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'ajax_section' => 'presences', 'presence_sort' => 'name', 'presence_dir' => 'desc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(200)
            ->assertSeeInOrder(['Dewi Kartika Hadir', 'Budi Santoso Hadir']);

        // Kolom sort tidak valid aman (fallback ke default tanpa error SQL)
        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'ajax_section' => 'rsvps', 'rsvp_sort' => 'invalid_col; DROP TABLE events;', 'rsvp_dir' => 'sideways']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(200);

        // Pencarian nama pada tabel Presensi tidak menghilangkan data tabel RSVP
        $this->actingAs($admin)
            ->get(route('admin.events.show', ['id' => $event->id, 'presence_search' => 'Dewi']))
            ->assertStatus(200)
            ->assertSee('Ahmad Fulan RSVP')
            ->assertSee('Siti Aminah RSVP')
            ->assertSee('Dewi Kartika Hadir')
            ->assertDontSee('Budi Santoso Hadir');

        // Export PDF Konfirmasi Kehadiran (RSVP) — tanpa filter & dengan filter nama
        $rsvpPdf = $this->actingAs($admin)->get(route('admin.events.rsvps.export_pdf', [
            'id' => $event->id,
            'rsvp_search' => 'Ahmad',
        ]));
        $rsvpPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $rsvpPdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $rsvpPdf->getContent());

        // Export PDF Daftar Kehadiran Presensi — tanpa filter & dengan filter nama
        $presencePdf = $this->actingAs($admin)->get(route('admin.events.presences.export_pdf', [
            'id' => $event->id,
            'presence_search' => 'Dewi',
        ]));
        $presencePdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $presencePdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $presencePdf->getContent());

        // Pengurus PAC lain ditolak (403) saat mencoba export PDF kegiatan PAC Rungkut
        $otherPacUser = User::factory()->create(['role' => 'member']);
        $otherPacMember = Member::create([
            'user_id' => $otherPacUser->id,
            'member_number' => 'ISNU-998877',
            'nik' => '3578998877665544',
            'full_name' => 'Ketua PAC Sukolilo',
            'birth_place' => 'Surabaya',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'address' => 'Jl. Sukolilo No. 1',
            'kelurahan' => 'Sukolilo',
            'kecamatan' => 'Sukolilo',
            'city' => 'Kota Surabaya',
            'occupation' => 'Pengurus',
            'phone' => '081299887766',
            'email' => $otherPacUser->email,
            'membership_status' => 'pengurus',
            'pac_id' => $pacB->id,
        ]);
        Position::create([
            'member_id' => $otherPacMember->id,
            'position_title' => 'Ketua',
            'level' => 'PAC',
            'pac_id' => $pacB->id,
            'period' => '2026-2030',
            'is_active' => true,
        ]);

        $this->actingAs($otherPacUser->fresh())
            ->get(route('admin.events.rsvps.export_pdf', $event->id))
            ->assertStatus(403);

        $this->actingAs($otherPacUser->fresh())
            ->get(route('admin.events.presences.export_pdf', $event->id))
            ->assertStatus(403);
    }

    public function test_unauthorized_officer_cannot_add_or_delete_media_links(): void
    {
        $sectionA = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi Media']);
        $sectionB = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi Kaderisasi']);
        $wakilKetuaB = $this->createOfficerUser('Wakil Ketua', $sectionB->id);

        $event = Event::create([
            'title' => 'Kegiatan Seksi Media',
            'unique_code' => 'evt-media-unauth',
            'section_id' => $sectionA->id,
            'location' => 'Surabaya',
            'method' => 'luring',
            'event_date' => now()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->subHour(),
            'presence_end_at' => now()->addHours(2),
            'status' => 'completed',
            'media_links' => [
                ['media_name' => 'NU Online', 'title' => 'Berita', 'url' => 'https://nu.or.id/test'],
            ],
        ]);

        $this->actingAs($wakilKetuaB)->post(route('admin.events.media_links.store', $event->id), [
            'media_links' => [
                ['media_name' => 'Kompas', 'title' => 'Test', 'url' => 'https://kompas.com/test'],
            ],
        ])->assertStatus(403);

        $this->actingAs($wakilKetuaB)->delete(route('admin.events.media_links.destroy', [$event->id, 0]))
            ->assertStatus(403);
    }

    public function test_completed_event_can_be_shared_publicly_with_full_recap_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $section = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi Pendidikan, Riset, dan Humaniora']);

        $event = Event::create([
            'title' => 'Seminar Nasional Deteksi Dini Bullying',
            'description' => 'Seminar penguatan deteksi dini bullying berbasis analisa sosiometri di sekolah.',
            'unique_code' => 'evt-share-public-01',
            'section_id' => $section->id,
            'location' => 'Zoom Meeting',
            'method' => 'daring',
            'event_date' => '2026-12-05',
            'start_time' => '09:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->subHours(4),
            'presence_end_at' => now()->subHour(),
            'lpj_file' => 'event_lpj/lpj-seminar-bullying.pdf',
            'documentation_photos' => [
                'event_photos/foto-1.jpg',
                'event_photos/foto-2.jpg',
            ],
            'media_links' => [
                [
                    'media_name' => 'NU Online Jatim',
                    'title' => 'PC ISNU Surabaya Gelar Seminar Deteksi Bullying',
                    'url' => 'https://jatim.nu.or.id/seminar-bullying-isnu',
                ],
            ],
            'status' => 'planned',
            'created_by' => $admin->id,
        ]);

        EventPresence::create([
            'event_id' => $event->id,
            'name' => 'Peserta Hadir 1',
            'attended_at' => now()->subHours(2),
        ]);
        EventPresence::create([
            'event_id' => $event->id,
            'name' => 'Peserta Hadir 2',
            'attended_at' => now()->subHours(2),
        ]);

        // Saat status masih planned: halaman publik belum dibuka (404) & kartu share publik tidak tampil
        $this->get(route('event.public.show', $event->unique_code))
            ->assertStatus(404);

        $this->actingAs($admin)
            ->get(route('admin.events.show', $event->id))
            ->assertStatus(200)
            ->assertDontSee('SHARE KEGIATAN TERLAKSANA');

        // Setelah status menjadi completed: kartu & tombol share publik tampil di detail kegiatan
        $event->update(['status' => 'completed']);

        $this->actingAs($admin)
            ->get(route('admin.events.show', $event->id))
            ->assertStatus(200)
            ->assertSee('SHARE KEGIATAN TERLAKSANA')
            ->assertSee('Salin Link Share Publik')
            ->assertSee(route('event.public.show', $event->unique_code));

        // Halaman publik dapat diakses tanpa login dan menampilkan seluruh informasi yang diminta
        auth()->logout();
        $this->get(route('event.public.show', $event->unique_code))
            ->assertStatus(200)
            ->assertSee('KEGIATAN TERLAKSANA')
            ->assertSee('Seminar Nasional Deteksi Dini Bullying')
            ->assertSee('5 Desember 2026')
            ->assertSee('09:00 - 12:00 WIB')
            ->assertSee('Seminar penguatan deteksi dini bullying berbasis analisa sosiometri di sekolah.')
            ->assertSee('2 Orang')
            ->assertSee('storage/event_lpj/lpj-seminar-bullying.pdf')
            ->assertSee('storage/event_photos/foto-1.jpg')
            ->assertSee('storage/event_photos/foto-2.jpg')
            ->assertSee('NU Online Jatim')
            ->assertSee('PC ISNU Surabaya Gelar Seminar Deteksi Bullying')
            ->assertSee('https://jatim.nu.or.id/seminar-bullying-isnu');
    }

    public function test_confirmed_rsvps_missing_from_presences_can_be_synced_and_download_certificate(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sectionA = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi Pendidikan']);
        $sectionB = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi Hukum']);
        $unauthorizedOfficer = $this->createOfficerUser('Wakil Ketua', $sectionB->id);

        $event = Event::create([
            'title' => 'Seminar Nasional Sosiometri',
            'unique_code' => 'evt-sync-rsvp-cert-01',
            'section_id' => $sectionA->id,
            'location' => 'Zoom Meeting',
            'method' => 'daring',
            'event_date' => now()->subDay()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->subDay(),
            'presence_end_at' => now()->subHours(20),
            'certificate_enabled' => true,
            'status' => 'completed',
            'created_by' => $admin->id,
        ]);

        // Peserta #1 sudah mengisi presensi dengan format 0812..., di RSVP tertulis +62812... -> TIDAK boleh diduplikasi
        EventPresence::create([
            'event_id' => $event->id,
            'name' => 'Peserta Sudah Hadir',
            'phone' => '081234567890',
            'institution_or_pac' => 'PC ISNU Surabaya',
            'attended_at' => now()->subDay(),
        ]);

        EventRsvp::create([
            'event_id' => $event->id,
            'name' => 'Peserta Sudah Hadir',
            'phone' => '+62 812-3456-7890',
            'institution_or_pac' => 'PC ISNU Surabaya',
            'attendance_status' => EventRsvp::STATUS_HADIR,
            'confirmed_at' => now()->subDay()->subHour(),
        ]);

        // Peserta #2 hanya mengisi konfirmasi (Akan Hadir), belum ada di presensi -> HARUS masuk & dapat sertifikat
        EventRsvp::create([
            'event_id' => $event->id,
            'name' => 'Peserta Konfirmasi Saja',
            'phone' => '085611112222',
            'institution_or_pac' => 'SMA Negeri 1 Surabaya',
            'attendance_status' => EventRsvp::STATUS_HADIR,
            'confirmed_at' => now()->subDay()->subMinutes(30),
        ]);

        // Peserta #3 konfirmasi Tidak Hadir -> TIDAK otomatis masuk bulk sync
        EventRsvp::create([
            'event_id' => $event->id,
            'name' => 'Peserta Tidak Hadir',
            'phone' => '085633334444',
            'institution_or_pac' => 'Instansi X',
            'attendance_status' => EventRsvp::STATUS_TIDAK_HADIR,
            'confirmed_at' => now()->subDay()->subMinutes(20),
        ]);

        // Peserta #4 konfirmasi Ragu -> dapat dimasukkan manual per baris
        $rsvpRagu = EventRsvp::create([
            'event_id' => $event->id,
            'name' => 'Peserta Ragu Tapi Hadir',
            'phone' => '085655556666',
            'institution_or_pac' => 'Instansi Y',
            'attendance_status' => EventRsvp::STATUS_RAGU,
            'confirmed_at' => now()->subDay()->subMinutes(10),
        ]);

        // Pengurus seksi lain ditolak (403)
        $this->actingAs($unauthorizedOfficer)
            ->post(route('admin.events.rsvps.sync_presences', $event->id))
            ->assertStatus(403);

        $this->actingAs($unauthorizedOfficer)
            ->post(route('admin.events.rsvps.sync_single_presence', [$event->id, $rsvpRagu->id]))
            ->assertStatus(403);

        // Halaman detail menampilkan jumlah peserta belum presensi (1 orang) dan modal konfirmasi (bukan native confirm)
        $this->actingAs($admin)
            ->get(route('admin.events.show', $event->id))
            ->assertStatus(200)
            ->assertSee('Masukkan ke Presensi (1)')
            ->assertSee('Sudah Presensi')
            ->assertSee('modalConfirmSyncPresence')
            ->assertDontSee('onsubmit="return confirm(', false);

        // Jalankan bulk sync -> hanya Peserta #2 yang ditambahkan (total presensi jadi 2)
        $this->actingAs($admin)
            ->post(route('admin.events.rsvps.sync_presences', $event->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals(2, EventPresence::where('event_id', $event->id)->count());

        $syncedPresence = EventPresence::where('event_id', $event->id)
            ->where('name', 'Peserta Konfirmasi Saja')
            ->firstOrFail();

        $this->assertNotEmpty($syncedPresence->certificate_number);
        $this->assertNotEmpty($syncedPresence->certificate_token);
        $this->assertNull(EventPresence::where('event_id', $event->id)->where('name', 'Peserta Tidak Hadir')->first());

        // Peserta yang disinkronkan langsung bisa mengunduh sertifikat PDF publik & ditemukan via lookup No. HP
        auth()->logout();
        $pdfResp = $this->get(route('event.certificate.download', $syncedPresence->certificate_token));
        $pdfResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfResp->getContent());

        $this->get(route('event.presence.show', ['code' => $event->unique_code, 'lookup' => '085611112222']))
            ->assertStatus(200)
            ->assertSee('Peserta Konfirmasi Saja')
            ->assertSee('Unduh Sertifikat (PDF)');

        // Bulk sync ulang bersifat idempoten (tidak membuat duplikat)
        $this->actingAs($admin)
            ->post(route('admin.events.rsvps.sync_presences', $event->id))
            ->assertRedirect();
        $this->assertEquals(2, EventPresence::where('event_id', $event->id)->count());

        // Sinkronisasi per baris untuk peserta Ragu berhasil & langsung menerbitkan sertifikat
        $this->actingAs($admin)
            ->post(route('admin.events.rsvps.sync_single_presence', [$event->id, $rsvpRagu->id]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $raguPresence = EventPresence::where('event_id', $event->id)
            ->where('name', 'Peserta Ragu Tapi Hadir')
            ->firstOrFail();
        $this->assertNotEmpty($raguPresence->certificate_number);
        $this->assertEquals(3, EventPresence::where('event_id', $event->id)->count());
    }

    public function test_admin_ketua_and_sekretaris_can_add_manual_presence_for_registered_sikap_members_via_ajax(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin SIKAP']);
        $ketuaPc = $this->createOfficerUser('Ketua');
        $sekretarisPc = $this->createOfficerUser('Sekretaris');
        $bendaharaPc = $this->createOfficerUser('Bendahara');

        $sectionPc = Section::create(['level' => 'PC ISNU', 'name' => 'Seksi Organisasi']);
        $event = Event::create([
            'title' => 'Rapat Koordinasi Pengurus PC ISNU',
            'unique_code' => 'evt-manual-pres-01',
            'section_id' => $sectionPc->id,
            'location' => 'Kantor PCNU Surabaya',
            'method' => 'luring',
            'event_date' => now()->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'presence_start_at' => now()->subHour(),
            'presence_end_at' => now()->addHours(2),
            'certificate_enabled' => true,
            'status' => 'completed',
            'created_by' => $admin->id,
        ]);

        // Buat anggota terverifikasi, pengurus, dan calon (belum terdaftar/terverifikasi)
        $verifiedUser = $this->createMemberUser('Ahmad Anggota Terverifikasi', '081211110001');
        $verifiedMember = $verifiedUser->member;

        $pengurusMember = $ketuaPc->member;
        $pengurusMember->update(['full_name' => 'Dr. Ketua Pengurus SIKAP']);

        $pendingUser = User::factory()->create(['role' => 'member']);
        $pendingMember = Member::create([
            'user_id' => $pendingUser->id,
            'member_number' => null,
            'nik' => '3578000011112222',
            'full_name' => 'Ahmad Belum Terverifikasi',
            'birth_place' => 'Surabaya',
            'birth_date' => '1992-01-01',
            'gender' => 'L',
            'address' => 'Jl. Bubutan No. 2',
            'kelurahan' => 'Bubutan',
            'kecamatan' => 'Bubutan',
            'city' => 'Kota Surabaya',
            'occupation' => 'Guru',
            'phone' => '081211110099',
            'email' => $pendingUser->email,
            'membership_status' => 'menunggu_verifikasi',
        ]);

        // Admin, Ketua, dan Sekretaris melihat tombol Tambah Presensi Manual
        foreach ([$admin, $ketuaPc, $sekretarisPc] as $allowed) {
            $this->actingAs($allowed)
                ->get(route('admin.events.show', $event->id))
                ->assertStatus(200)
                ->assertSee('Tambah Presensi Manual')
                ->assertSee('modalManualPresence')
                ->assertSee('manualSaveProgressWrap');
        }

        // Bendahara tidak melihat tombol & ditolak (403) pada endpoint search & store manual
        $this->actingAs($bendaharaPc)
            ->get(route('admin.events.show', $event->id))
            ->assertStatus(200)
            ->assertDontSee('Tambah Presensi Manual');

        $this->actingAs($bendaharaPc)
            ->getJson(route('admin.events.presences.search_members', ['id' => $event->id, 'q' => 'Ahmad']))
            ->assertStatus(403);

        $this->actingAs($bendaharaPc)
            ->postJson(route('admin.events.presences.manual_store', $event->id), [
                'member_ids' => [$verifiedMember->id],
            ])
            ->assertStatus(403);

        // Pencarian AJAX berdasarkan nama hanya mengembalikan anggota terverifikasi/pengurus SIKAP (bukan menunggu_verifikasi)
        $searchResp = $this->actingAs($sekretarisPc)
            ->getJson(route('admin.events.presences.search_members', ['id' => $event->id, 'q' => 'Ahmad']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ]);
        $searchResp->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonFragment(['full_name' => 'Ahmad Anggota Terverifikasi', 'already_present' => false])
            ->assertJsonMissing(['full_name' => 'Ahmad Belum Terverifikasi']);

        // Gagal (422) jika mencoba memasukkan member yang belum terverifikasi
        $this->actingAs($sekretarisPc)
            ->postJson(route('admin.events.presences.manual_store', $event->id), [
                'member_ids' => [$pendingMember->id],
            ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422);

        // Tambah presensi manual via AJAX untuk anggota terverifikasi & pengurus sekaligus
        $storeResp = $this->actingAs($ketuaPc)
            ->postJson(route('admin.events.presences.manual_store', $event->id), [
                'member_ids' => [$verifiedMember->id, $pengurusMember->id],
                'notes' => 'Hadir langsung di ruangan',
            ], ['X-Requested-With' => 'XMLHttpRequest']);

        $storeResp->assertStatus(201)
            ->assertJson([
                'success' => true,
                'added_count' => 2,
                'skipped_count' => 0,
                'total_presences' => 2,
            ])
            ->assertJsonStructure(['table_html', 'message']);

        $presence = EventPresence::where('event_id', $event->id)
            ->where('member_id', $verifiedMember->id)
            ->firstOrFail();
        $this->assertNotEmpty($presence->certificate_number);
        $this->assertNotEmpty($presence->certificate_token);
        $this->assertStringContainsString('Hadir langsung di ruangan', (string) $presence->notes);

        // Pencarian ulang menandai peserta yang sudah masuk sebagai already_present = true
        $this->actingAs($admin)
            ->getJson(route('admin.events.presences.search_members', ['id' => $event->id, 'q' => 'Ahmad']))
            ->assertStatus(200)
            ->assertJsonFragment(['full_name' => 'Ahmad Anggota Terverifikasi', 'already_present' => true]);

        // Submit ulang peserta yang sama tidak membuat duplikat
        $this->actingAs($admin)
            ->postJson(route('admin.events.presences.manual_store', $event->id), [
                'member_ids' => [$verifiedMember->id],
            ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'added_count' => 0,
                'skipped_count' => 1,
                'total_presences' => 2,
            ]);
    }

    protected function createMemberUser(string $fullName, string $phone): User
    {
        $user = User::factory()->create([
            'name' => $fullName,
            'phone' => $phone,
            'role' => 'member',
        ]);

        Member::create([
            'user_id' => $user->id,
            'member_number' => 'ISNU-'.fake()->numerify('######'),
            'nik' => '3578'.fake()->numerify('############'),
            'full_name' => $fullName,
            'birth_place' => 'Surabaya',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'address' => 'Jl. Gayungan No. 1',
            'kelurahan' => 'Gayungan',
            'kecamatan' => 'Gayungan',
            'city' => 'Kota Surabaya',
            'occupation' => 'Dosen',
            'phone' => $phone,
            'email' => $user->email,
            'membership_status' => 'terverifikasi',
        ]);

        return $user->fresh();
    }

    protected function createOfficerUser(string $positionTitle, ?int $sectionId = null): User
    {
        $user = User::factory()->create(['role' => 'member']);
        $member = Member::create([
            'user_id' => $user->id,
            'member_number' => 'ISNU-'.fake()->numerify('######'),
            'nik' => '3578'.fake()->numerify('############'),
            'full_name' => 'Pengurus '.$positionTitle,
            'birth_place' => 'Surabaya',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'address' => 'Jl. Gayungan No. 1',
            'kelurahan' => 'Gayungan',
            'kecamatan' => 'Gayungan',
            'city' => 'Kota Surabaya',
            'occupation' => 'Pengurus',
            'phone' => '0812'.fake()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'membership_status' => 'pengurus',
        ]);
        Position::create([
            'member_id' => $member->id,
            'position_title' => $positionTitle,
            'level' => 'Kota',
            'section_id' => $sectionId,
            'period' => '2026-2030',
            'is_active' => true,
        ]);

        return $user->fresh();
    }
}
