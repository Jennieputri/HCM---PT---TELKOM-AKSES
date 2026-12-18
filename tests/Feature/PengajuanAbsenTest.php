<?php

namespace Tests\Feature;

use App\Models\AuthModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengajuanAbsenTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private $karyawan;

    private $hcm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->karyawan = $this->createEmployee(1001, AuthModel::ROLE_USER);
        $this->hcm      = $this->createEmployee(9001, AuthModel::ROLE_HCM);
    }

    public function test_tanggal_bentrok_ditolak_sampai_pengajuan_lama_ditolak_hcm()
    {
        $this->submitSakit()->assertOk();
        $this->submitSakit()->assertJsonValidationErrors('tanggal_mulai');

        $keputusan = ['id' => DB::table('tb_absen')->value('id'), 'keterangan_admin' => 'Data kurang lengkap'];

        $this->postJson('/ajax/operasional/absen/reject', $keputusan)->assertForbidden();
        $this->actingAs($this->hcm)->postJson('/ajax/operasional/absen/reject', $keputusan)->assertOk();
        $this->assertDatabaseHas('tb_absen', ['id' => $keputusan['id'], 'status' => 'Ditolak', 'disetujui_oleh' => 9001]);

        $this->submitSakit()->assertOk();
    }

    public function test_surat_dokter_hanya_untuk_pemilik_dan_hcm()
    {
        Storage::fake('local');

        $this->submitSakit(['surat_dokter' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf')])->assertOk();

        $suratUrl = '/operasional/absen/'.DB::table('tb_absen')->value('id').'/surat-dokter';

        $this->get($suratUrl)->assertOk();
        $this->actingAs($this->hcm)->get($suratUrl)->assertOk();
        $this->actingAs($this->createEmployee(1002, AuthModel::ROLE_USER))->get($suratUrl)->assertForbidden();
    }

    public function test_isian_jenis_lain_diabaikan_dan_tidak_menyimpan_file()
    {
        Storage::fake('local');

        $this->actingAs($this->karyawan)->postJson('/ajax/operasional/absen/save', [
            'jenis'                => 'SPPD',
            'tanggal_surat'        => '2027-03-01',
            'perihal_pekerjaan'    => 'Survei jaringan',
            'lokasi_pekerjaan'     => 'Kasongan',
            'sppd_tanggal_mulai'   => '2027-03-02',
            'sppd_tanggal_selesai' => '2027-03-03',
            'sppd_karyawan'        => [['nik' => '1001', 'nama' => 'Budi', 'position' => 'Staff', 'kota_asal' => 'Palangkaraya', 'kota_tujuan' => 'Kasongan']],
            'cuti_tanggal_mulai'   => '2027-03-10',
            'cuti_tanggal_selesai' => '2027-03-01',
            'surat_dokter'         => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf'),
        ])->assertOk();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_cuti_tahunan_tidak_boleh_melebihi_sisa_cuti()
    {
        config(['absen.jatah_cuti_tahunan' => 12]);

        $this->submitCutiTahunan('2027-04-01', '2027-04-10')->assertOk();
        $this->submitCutiTahunan('2027-05-01', '2027-05-03')->assertJsonValidationErrors('cuti_tanggal_selesai');

        $absenId = DB::table('tb_absen')->value('id');

        $this->submitCutiTahunan('2027-04-01', '2027-04-12', ['id' => $absenId])->assertOk();
        $this->submitCutiTahunan('2027-04-01', '2027-04-13', ['id' => $absenId])->assertJsonValidationErrors('cuti_tanggal_selesai');
        $this->submitCutiTahunan('2028-05-01', '2028-05-03')->assertOk();
    }

    public function test_ganti_nik_memindahkan_pengajuan()
    {
        $this->submitSakit()->assertOk();

        $this->actingAs($this->hcm)->postJson('/ajax/employee/save', [
            'id'      => $this->karyawan->id,
            'nik'     => 1099,
            'name'    => $this->karyawan->name,
            'role_id' => $this->karyawan->role_id,
            'status'  => AuthModel::STATUS_ACTIVE,
        ])->assertOk();

        $this->assertDatabaseHas('tb_absen', ['nik_karyawan' => 1099]);
        $this->assertDatabaseMissing('tb_absen', ['nik_karyawan' => 1001]);
    }

    private function submitCutiTahunan(string $tanggalMulai, string $tanggalSelesai, array $tambahan = [])
    {
        return $this->actingAs($this->karyawan)->postJson('/ajax/operasional/absen/save', [
            'jenis'                => 'Cuti',
            'jenis_cuti'           => 'Tahunan',
            'cuti_tanggal_mulai'   => $tanggalMulai,
            'cuti_tanggal_selesai' => $tanggalSelesai,
            'alamat_selama_cuti'   => 'Palangkaraya',
            'telepon_cuti'         => '081234567890',
            'alasan_cuti'          => 'Keperluan keluarga',
            ...$tambahan,
        ]);
    }

    private function submitSakit(array $tambahan = [])
    {
        return $this->actingAs($this->karyawan)->postJson('/ajax/operasional/absen/save', [
            'jenis'           => 'Sakit',
            'tanggal_mulai'   => '2027-03-01',
            'tanggal_selesai' => '2027-03-02',
            'keterangan'      => 'Demam',
            ...$tambahan,
        ]);
    }
}
