<?php

namespace Tests;

use App\Models\AuthModel;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        if ($app['config']->get('database.default') !== 'sqlite' || $app['config']->get('database.connections.sqlite.database') !== ':memory:')
        {
            throw new RuntimeException('Tes hanya boleh memakai SQLite di memori. Jalankan "php artisan config:clear" lalu ulangi.');
        }

        $app['config']->set('logging.channels.security', ['driver' => 'null']);
        $app['config']->set('logging.channels.audit', ['driver' => 'null']);

        return $app;
    }

    protected function createEmployee(int $nik, string $roleName, int $status = AuthModel::STATUS_ACTIVE)
    {
        DB::table('tb_employee')->insert([
            'role_id' => DB::table('tb_role')->where('name', $roleName)->value('id'),
            'nik'     => $nik,
            'name'    => 'Karyawan '.$nik,
            'status'  => $status,
        ]);

        return AuthModel::findByNik($nik);
    }
}
