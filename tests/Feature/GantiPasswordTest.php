<?php

namespace Tests\Feature;

use App\Models\AuthModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GantiPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const PASSWORD_AWAL = '1001@2027';

    private const PASSWORD_BARU = 'rahasia-baru-7';

    protected function setUp(): void
    {
        parent::setUp();

        $this->createEmployee(1001, AuthModel::ROLE_USER);
        DB::table('tb_employee')->where('nik', 1001)->update([
            'password'             => Hash::make(self::PASSWORD_AWAL),
            'must_change_password' => true,
        ]);
    }

    public function test_semua_halaman_tertutup_sampai_password_diganti()
    {
        $this->login(self::PASSWORD_AWAL);

        $this->get('/')->assertRedirect('/ganti-password');
        $this->get('/operasional/absen')->assertRedirect('/ganti-password');
        $this->postJson('/ajax/operasional/absen/list')->assertForbidden();
        $this->get('/ganti-password')->assertOk()->assertSee('password awal');

        $this->submitPassword(self::PASSWORD_BARU)->assertRedirect('/');
        $this->get('/')->assertOk();
        $this->post('/logout');

        $this->login(self::PASSWORD_AWAL);
        $this->assertGuest();
        $this->login(self::PASSWORD_BARU);
        $this->get('/')->assertOk();
    }

    public function test_password_lemah_ditolak()
    {
        $this->login(self::PASSWORD_AWAL);

        foreach ([self::PASSWORD_AWAL, 'aman-1001-aman', 'pendek1', 'hanyahuruf', '8877665544'] as $passwordLemah)
        {
            $this->travel(2)->minutes();
            $this->submitPassword($passwordLemah)->assertSessionHasErrors('password');
        }

        $this->submitPassword(self::PASSWORD_BARU, 'salah')->assertSessionHasErrors('current_password');
        $this->assertTrue(AuthModel::findByNik(1001)->must_change_password);
    }

    public function test_sesi_lain_berakhir_setelah_password_diganti()
    {
        $this->login(self::PASSWORD_AWAL);
        $this->get('/ganti-password')->assertOk();

        DB::table('tb_employee')->where('nik', 1001)->update(['password' => Hash::make(self::PASSWORD_BARU)]);
        $this->app['auth']->forgetGuards();

        $this->get('/ganti-password')->assertRedirect('/login');
    }

    public function test_password_yang_diatur_hcm_wajib_diganti()
    {
        $hcm      = $this->createEmployee(9001, AuthModel::ROLE_HCM);
        $karyawan = AuthModel::findByNik(1001);

        $karyawan->changePassword(self::PASSWORD_BARU);

        foreach ([[$karyawan, true], [$hcm, false]] as [$target, $wajibGanti])
        {
            $this->actingAs($hcm)->postJson('/ajax/employee/save', [
                'id'       => $target->id,
                'nik'      => $target->nik,
                'name'     => $target->name,
                'role_id'  => $target->role_id,
                'status'   => AuthModel::STATUS_ACTIVE,
                'password' => 'password-dari-hcm1',
            ])->assertOk();

            $this->assertSame($wajibGanti, AuthModel::findByNik($target->nik)->must_change_password);
        }
    }

    private function login(string $password)
    {
        return $this->post('/login', ['nik' => 1001, 'password' => $password]);
    }

    private function submitPassword(string $password, string $currentPassword = self::PASSWORD_AWAL)
    {
        return $this->post('/ganti-password', [
            'current_password'      => $currentPassword,
            'password'              => $password,
            'password_confirmation' => $password,
        ]);
    }
}
