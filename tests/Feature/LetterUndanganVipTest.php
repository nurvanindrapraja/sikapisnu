<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\Member;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LetterUndanganVipTest extends TestCase
{
    use RefreshDatabase;

    protected function createPcOfficer(string $title, string $name): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'member',
            'is_active' => true,
        ]);

        $member = Member::create([
            'user_id' => $user->id,
            'full_name' => $name,
            'nik' => '3578'.str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
            'member_number' => 'ISNU-SBY-26-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
            'email' => $user->email,
            'phone' => '0812345'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
            'occupation' => 'Akademisi',
            'birth_place' => 'Surabaya',
            'birth_date' => '1988-05-01',
            'gender' => 'L',
            'address' => 'Jl. Bubutan VI/2 Surabaya',
            'kelurahan' => 'Bubutan',
            'kecamatan' => 'Bubutan',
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

    public function test_surat_undangan_vip_creation_a5_landscape_pdf_and_ettd_workflow(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Admin PC ISNU',
            'role' => 'admin_kota',
            'is_active' => true,
        ]);
        $sekretarisPc = $this->createPcOfficer('Sekretaris', 'Dr. Moh Farih Fahmi, S.Pd., M.Pd');
        $ketuaPc = $this->createPcOfficer('Ketua', 'Nurvan Indra Praja, S.Kom., M.MT.');

        // 1. Halaman daftar surat menampilkan opsi jenis Surat Undangan VIP (A5 Landscape)
        $indexRes = $this->actingAs($admin)->get(route('admin.letters.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Surat Undangan VIP');
        $indexRes->assertSee('A5 Landscape');

        // 2. Halaman form create dengan type=surat_undangan_vip
        $createFormRes = $this->actingAs($admin)->get(route('admin.letters.create', ['type' => Letter::TYPE_UNDANGAN_VIP]));
        $createFormRes->assertStatus(200);
        $createFormRes->assertSee('Undangan VIP');
        $createFormRes->assertSee('A5 Landscape');

        // 3. Simpan konsep Surat Undangan VIP & ajukan ke Sekretaris
        $isiUndangan = '<p>Dengan memohon rahmat Allah SWT, kami mengharap kehadiran Bapak/Ibu pada:</p>'
            .'<table class="table-borderless" border="0"><tbody>'
            .'<tr><td>Hari / Tanggal</td><td>:</td><td><strong>Sabtu, 16 Januari 2027</strong></td></tr>'
            .'<tr><td>Waktu</td><td>:</td><td>09.00 WIB - Selesai</td></tr>'
            .'<tr><td>Tempat</td><td>:</td><td>Gedung PCNU Kota Surabaya</td></tr>'
            .'<tr><td>Acara</td><td>:</td><td>Pelantikan &amp; Raker PC ISNU Kota Surabaya</td></tr>'
            .'</tbody></table>';

        $storeRes = $this->actingAs($admin)->post(route('admin.letters.store'), [
            'letter_type' => Letter::TYPE_UNDANGAN_VIP,
            'level' => Letter::LEVEL_PC,
            'letter_number' => '010/PC-VI/ISNU-SBY/XII/2026',
            'roman_month' => 'XII',
            'year' => '2026',
            'date_letter' => '2026-12-31',
            'kota_asal' => 'Surabaya',
            'perihal' => 'Undangan Pelantikan & Raker PC ISNU Kota Surabaya',
            'tujuan_surat' => 'Bapak Walikota Surabaya',
            'kota_tujuan' => 'Surabaya',
            'isi_surat' => $isiUndangan,
            'action' => 'submit_secretary',
        ]);

        $letter = Letter::where('letter_type', Letter::TYPE_UNDANGAN_VIP)->firstOrFail();
        $storeRes->assertRedirect(route('admin.letters.show', $letter->id));

        $this->assertTrue($letter->isUndanganVip());
        $this->assertSame('Surat Undangan VIP', $letter->letter_type_label);
        $this->assertSame(Letter::STATUS_MENUNGGU_SEKRETARIS, $letter->status);
        $this->assertNotNull($letter->pdf_path);
        Storage::disk('public')->assertExists($letter->pdf_path);

        // 4. Verifikasi ukuran kertas PDF adalah A5 Landscape (~595.28 x 419.53 pt)
        $pdfBinary = Storage::disk('public')->get($letter->pdf_path);
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertMatchesRegularExpression('/\/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+595\.\d+\s+419\.\d+\s*\]/', $pdfBinary);

        // 5. Pratinjau halaman detail & modal menampilkan kartu Undangan VIP dengan Logo ISNU di tengah atas
        $showRes = $this->actingAs($admin)->get(route('admin.letters.show', $letter->id));
        $showRes->assertStatus(200);
        $showRes->assertSee('UNDANGAN VIP');
        $showRes->assertSee('A5 Landscape (210 &times; 148 mm)', false);
        $showRes->assertSee('images/logo_isnu.png');
        $showRes->assertSee('Bapak Walikota Surabaya');

        $previewModalRes = $this->actingAs($admin)->get(route('admin.letters.preview', $letter->id));
        $previewModalRes->assertStatus(200);
        $previewModalRes->assertSee('UNDANGAN VIP');
        $previewModalRes->assertSee('images/logo_isnu.png');

        // 6. Filter daftar surat berdasarkan letter_type=surat_undangan_vip
        $filterRes = $this->actingAs($admin)->get(route('admin.letters.index', ['letter_type' => Letter::TYPE_UNDANGAN_VIP]));
        $filterRes->assertStatus(200);
        $filterRes->assertSee('010/PC-VI/ISNU-SBY/XII/2026');
        $filterRes->assertSee('Bapak Walikota Surabaya');

        // 7. Penandatanganan bertahap Sekretaris -> Ketua & verifikasi PDF final A5 landscape
        $this->actingAs($sekretarisPc)
            ->post(route('admin.letters.sign-secretary', $letter->id))
            ->assertRedirect(route('admin.letters.show', $letter->id));

        $letter->refresh();
        $this->assertSame(Letter::STATUS_MENUNGGU_KETUA, $letter->status);

        $this->actingAs($ketuaPc)
            ->post(route('admin.letters.sign-chairman', $letter->id))
            ->assertRedirect(route('admin.letters.show', $letter->id));

        $letter->refresh();
        $this->assertSame(Letter::STATUS_SELESAI, $letter->status);

        $finalPdfBinary = Storage::disk('public')->get($letter->pdf_path);
        $this->assertStringStartsWith('%PDF-', $finalPdfBinary);
        $this->assertMatchesRegularExpression('/\/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+595\.\d+\s+419\.\d+\s*\]/', $finalPdfBinary);
    }
}
