<?php

namespace Tests\Feature;

use App\Models\AuthModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_tamu_diarahkan_ke_login()
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_sesi_akun_nonaktif_diakhiri()
    {
        $karyawan = $this->createEmployee(1001, AuthModel::ROLE_USER, AuthModel::STATUS_INACTIVE);

        $this->actingAs($karyawan)->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_hanya_hcm_yang_bisa_menyimpan_sto()
    {
        $sto = [
            'kode_sto'  => 'PLK',
            'nama_sto'  => 'Palangkaraya',
            'alamat'    => 'Jalan Uji',
            'latitude'  => -2.2,
            'longitude' => 113.9,
            'status'    => 'Aktif',
        ];

        $this->actingAs($this->createEmployee(1001, AuthModel::ROLE_USER))
            ->postJson('/ajax/operasional/sto/save', $sto)
            ->assertForbidden();

        $this->actingAs($this->createEmployee(9001, AuthModel::ROLE_HCM))
            ->postJson('/ajax/operasional/sto/save', $sto)
            ->assertOk();
    }

    public function test_karyawan_hanya_bisa_mengubah_alat_kerja_sendiri()
    {
        $pemilik      = $this->createEmployee(1001, AuthModel::ROLE_USER);
        $karyawanLain = $this->createEmployee(1002, AuthModel::ROLE_USER);
        $alatKerja    = [
            'kode_alat'          => 'ALT-1',
            'nama_alat'          => 'Tang',
            'tanggal_penyerahan' => '2026-12-01',
            'kondisi'            => 'Baik',
            'status'             => 'Belum Dikembalikan',
        ];

        $this->actingAs($pemilik)->postJson('/ajax/operasional/alat-kerja/save', $alatKerja)->assertOk();

        $alatKerja['id'] = DB::table('tb_alat_kerja')->value('id');

        $this->actingAs($karyawanLain)->postJson('/ajax/operasional/alat-kerja/save', $alatKerja)->assertForbidden();
        $this->postJson('/ajax/operasional/alat-kerja/delete', ['id' => $alatKerja['id']])->assertForbidden();
        $this->actingAs($pemilik)->postJson('/ajax/operasional/alat-kerja/save', $alatKerja)->assertOk();
    }

    public function test_hcm_tidak_bisa_mengunci_akunnya_sendiri()
    {
        $hcm       = $this->createEmployee(9001, AuthModel::ROLE_HCM);
        $perubahan = ['id' => $hcm->id, 'nik' => 9001, 'name' => $hcm->name, 'role_id' => $hcm->role_id, 'status' => 0];

        $this->actingAs($hcm)->postJson('/ajax/employee/save', $perubahan)->assertJsonValidationErrors('status');
    }

    public function test_role_bawaan_tidak_bisa_dihapus()
    {
        $hcm = $this->createEmployee(9001, AuthModel::ROLE_HCM);

        $this->actingAs($hcm)->postJson('/ajax/role/delete', ['id' => $hcm->role_id])->assertUnprocessable();
        $this->assertDatabaseHas('tb_role', ['id' => $hcm->role_id]);
    }
}
