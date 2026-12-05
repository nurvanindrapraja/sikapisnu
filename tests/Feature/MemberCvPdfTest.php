<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberCvPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_cv_pdf_masks_nik_after_first_five_digits(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $memberUser = User::factory()->create(['role' => 'member', 'name' => 'Nurvan Test']);

        $member = Member::create([
            'user_id' => $memberUser->id,
            'member_number' => 'ISNU-SBY-26-000005',
            'nik' => '3515142106860006',
            'full_name' => 'Nurvan Indra Praja, S.Kom., M.MT.',
            'birth_place' => 'Surabaya',
            'birth_date' => '1986-06-21',
            'gender' => 'L',
            'address' => 'Jl Tambak Medokan Ayu Gg 1C No 47',
            'kelurahan' => 'MEDOKAN AYU',
            'kecamatan' => 'RUNGKUT',
            'city' => 'KOTA SURABAYA',
            'occupation' => 'ASN / PNS',
            'phone' => '081330278721',
            'email' => $memberUser->email,
            'membership_status' => 'pengurus',
        ]);

        // Accessor masked_nik menampilkan 5 digit awal dan sisanya *
        $this->assertEquals('35151***********', $member->masked_nik);

        // Edge case: NIK kosong atau <= 5 karakter
        $this->assertEquals('-', (new Member(['nik' => null]))->masked_nik);
        $this->assertEquals('****', (new Member(['nik' => '1234']))->masked_nik);

        // Render template CV PDF menampilkan NIK tersamar dan tidak memuat NIK asli
        $html = view('pdf.cv_member', [
            'member' => $member,
            'downloadTimestamp' => now()->format('d/m/Y H:i').' WIB',
            'downloadedBy' => $admin->name,
        ])->render();

        $this->assertStringContainsString('35151***********', $html);
        $this->assertStringNotContainsString('3515142106860006', $html);

        // Endpoint download CV PDF dari akun Anggota & Admin berjalan normal
        $memberResp = $this->actingAs($memberUser)->get(route('member.cv.download'));
        $memberResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $memberResp->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $memberResp->getContent());

        $adminResp = $this->actingAs($admin)->get(route('admin.anggota.cv.download', $member->id));
        $adminResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $adminResp->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $adminResp->getContent());
    }
}
