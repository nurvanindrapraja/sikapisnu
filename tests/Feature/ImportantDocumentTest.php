<?php

namespace Tests\Feature;

use App\Models\ImportantDocument;
use App\Models\Member;
use App\Models\Mwc;
use App\Models\Pac;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportantDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_based_access_for_viewing_and_managing_important_documents(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Sistem']);
        $ketuaPc = $this->createOfficerUser('Ketua', 'Kota', null, 'Ketua PC ISNU');
        $wakilKetuaPc = $this->createOfficerUser('Wakil Ketua', 'Kota', null, 'Wakil Ketua PC ISNU');
        $sekretarisPc = $this->createOfficerUser('Sekretaris', 'Kota', null, 'Sekretaris PC ISNU');
        $wakilSekretarisPc = $this->createOfficerUser('Wakil Sekretaris', 'Kota', null, 'Wakil Sekretaris PC ISNU');
        $bendaharaPc = $this->createOfficerUser('Bendahara', 'Kota', null, 'Bendahara PC ISNU');
        $wakilBendaharaPc = $this->createOfficerUser('Wakil Bendahara', 'Kota', null, 'Wakil Bendahara PC ISNU');

        // Akun yang TIDAK boleh mengakses menu ini
        $koorSeksiPc = $this->createOfficerUser('Koordinator Seksi', 'Kota', null, 'Koor Seksi PC');
        $dewanPenasehatPc = $this->createOfficerUser('Ketua Dewan Penasehat', 'Kota', null, 'Dewan Penasehat PC');
        $mwc = Mwc::create(['name' => 'MWCNU Rungkut', 'code' => 'MWC-RUNGKUT']);
        $pac = Pac::create(['mwc_id' => $mwc->id, 'name' => 'PAC ISNU Rungkut', 'kecamatan' => 'Rungkut', 'code' => 'PAC-RUNGKUT']);
        $ketuaPac = $this->createOfficerUser('Ketua', 'PAC', $pac->id, 'Ketua PAC Rungkut');
        $regularMember = User::factory()->create(['role' => 'member', 'name' => 'Anggota Biasa']);

        // 1. Admin, Ketua, Sekretaris, Bendahara PC dapat mengakses halaman & melihat tombol Unggah Dokumen Baru
        foreach ([$admin, $ketuaPc, $sekretarisPc, $bendaharaPc] as $manager) {
            $this->actingAs($manager)
                ->get(route('admin.important_documents.index'))
                ->assertStatus(200)
                ->assertSee('Daftar Dokumen Penting ISNU')
                ->assertSee('Unggah Dokumen Baru')
                ->assertSee('docSlideAlertContainer')
                ->assertSee('docUploadProgressWrap');
        }

        // 2. Wakil Ketua, Wakil Sekretaris, Wakil Bendahara PC dapat mengakses & melihat, tapi TIDAK bisa unggah/entri
        foreach ([$wakilKetuaPc, $wakilSekretarisPc, $wakilBendaharaPc] as $viewerOnly) {
            $this->actingAs($viewerOnly)
                ->get(route('admin.important_documents.index'))
                ->assertStatus(200)
                ->assertSee('Daftar Dokumen Penting ISNU')
                ->assertSee('Mode Lihat')
                ->assertDontSee('Unggah Dokumen Baru');

            $pdfFile = UploadedFile::fake()->create('mou.pdf', 120, 'application/pdf');
            $this->actingAs($viewerOnly)
                ->postJson(route('admin.important_documents.store'), [
                    'title' => 'MoU Tidak Sah',
                    'document_number' => '001/MOU/2026',
                    'issued_date' => '2026-12-01',
                    'document_file' => $pdfFile,
                ], ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertStatus(403);
        }

        // 3. Pengurus Seksi, Dewan Penasehat, Ketua PAC, dan Anggota Biasa ditolak (403)
        foreach ([$koorSeksiPc, $dewanPenasehatPc, $ketuaPac, $regularMember] as $deniedUser) {
            $this->actingAs($deniedUser)
                ->get(route('admin.important_documents.index'))
                ->assertStatus(403);
        }
    }

    public function test_ajax_pdf_upload_records_automatic_timestamp_and_uploader_and_supports_preview_download_update_delete(): void
    {
        Storage::fake('public');

        $sekretarisPc = $this->createOfficerUser('Sekretaris', 'Kota', null, 'Dr. Sekretaris PC ISNU');
        $wakilKetuaPc = $this->createOfficerUser('Wakil Ketua', 'Kota', null, 'Wakil Ketua PC ISNU');

        // 1. File bukan PDF ditolak (422)
        $badFile = UploadedFile::fake()->create('nota.jpg', 50, 'image/jpeg');
        $this->actingAs($sekretarisPc)
            ->postJson(route('admin.important_documents.store'), [
                'title' => 'MoU Salah Format',
                'document_number' => '010/MoU/PC-ISNU-SBY/XII/2026',
                'issued_date' => '2026-12-05',
                'document_file' => $badFile,
            ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['document_file']);

        // 2. Upload PDF valid melalui AJAX berhasil (201) & mencatat waktu entri + akun pengunggah otomatis
        $pdfFile = UploadedFile::fake()->create('mou-unair.pdf', 250, 'application/pdf');
        $uploadResp = $this->actingAs($sekretarisPc)
            ->post(route('admin.important_documents.store'), [
                'title' => 'Nota Kesepahaman PC ISNU Surabaya dengan UNAIR',
                'document_number' => '012/MoU/PC-ISNU-SBY/XII/2026',
                'category' => 'Nota Kesepahaman (MoU)',
                'issued_date' => '2026-12-05',
                'document_file' => $pdfFile,
            ], [
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'application/json',
            ]);

        $uploadResp->assertStatus(201)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'document' => ['id', 'title', 'document_number', 'uploaded_by_name', 'uploaded_at_label'],
                'table_html',
                'stats' => ['total', 'this_month', 'mou_pks'],
            ]);

        $doc = ImportantDocument::firstOrFail();
        $this->assertEquals('Nota Kesepahaman PC ISNU Surabaya dengan UNAIR', $doc->title);
        $this->assertEquals('012/MoU/PC-ISNU-SBY/XII/2026', $doc->document_number);
        $this->assertEquals('2026-12-05', $doc->issued_date->format('Y-m-d'));
        $this->assertEquals($sekretarisPc->id, $doc->uploaded_by);
        $this->assertNotNull($doc->uploaded_at);
        $this->assertTrue(Storage::disk('public')->exists($doc->file_path));

        // 3. Wakil Ketua PC dapat melihat via live search AJAX, preview PDF inline, dan download PDF
        $this->actingAs($wakilKetuaPc)
            ->get(route('admin.important_documents.index', ['search' => 'UNAIR']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertStatus(200)
            ->assertSee('Nota Kesepahaman PC ISNU Surabaya dengan UNAIR')
            ->assertSee('Dr. Sekretaris PC ISNU');

        $previewResp = $this->actingAs($wakilKetuaPc)
            ->get(route('admin.important_documents.preview', $doc->id));
        $previewResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $previewResp->headers->get('content-type'));
        $this->assertStringContainsString('inline', (string) $previewResp->headers->get('content-disposition'));

        $downloadResp = $this->actingAs($wakilKetuaPc)
            ->get(route('admin.important_documents.download', $doc->id));
        $downloadResp->assertStatus(200);

        // Wakil Ketua PC tidak boleh edit/hapus (403)
        $this->actingAs($wakilKetuaPc)
            ->putJson(route('admin.important_documents.update', $doc->id), [
                'title' => 'Coba Edit',
                'document_number' => '999/MoU/2026',
                'issued_date' => '2026-12-06',
            ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(403);

        $this->actingAs($wakilKetuaPc)
            ->deleteJson(route('admin.important_documents.destroy', $doc->id), [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(403);

        // 4. Sekretaris PC dapat edit & hapus dokumen via AJAX
        $this->actingAs($sekretarisPc)
            ->putJson(route('admin.important_documents.update', $doc->id), [
                'title' => 'Perjanjian Kerjasama (PKS) PC ISNU & UNAIR',
                'document_number' => '012/PKS/PC-ISNU-SBY/XII/2026',
                'category' => 'Perjanjian Kerjasama (PKS)',
                'issued_date' => '2026-12-06',
            ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $doc->refresh();
        $this->assertEquals('Perjanjian Kerjasama (PKS) PC ISNU & UNAIR', $doc->title);

        $oldPath = $doc->file_path;
        $this->actingAs($sekretarisPc)
            ->deleteJson(route('admin.important_documents.destroy', $doc->id), [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertSoftDeleted('important_documents', ['id' => $doc->id]);
        $this->assertFalse(Storage::disk('public')->exists($oldPath));
    }

    protected function createOfficerUser(
        string $positionTitle,
        string $level,
        ?int $pacId = null,
        string $fullName = 'Pengurus Test'
    ): User {
        $user = User::factory()->create([
            'name' => $fullName,
            'role' => 'member',
        ]);

        $member = Member::create([
            'user_id' => $user->id,
            'member_number' => 'ISNU-'.fake()->numerify('######'),
            'nik' => '3578'.fake()->numerify('############'),
            'full_name' => $fullName,
            'birth_place' => 'Surabaya',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'address' => 'Jl. Bubutan No. 1',
            'kelurahan' => 'Bubutan',
            'kecamatan' => 'Bubutan',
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
            'period' => '2026-2030',
            'is_active' => true,
        ]);

        return $user->fresh();
    }
}
