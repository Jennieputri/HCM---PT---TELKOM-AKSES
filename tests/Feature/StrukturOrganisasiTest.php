<?php

namespace Tests\Feature;

use App\Models\StrukturOrganisasiModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StrukturOrganisasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_helpdesk_tampil_tepat_di_bawah_koordinatornya()
    {
        foreach (['Koordinator Helpdesk Palangkaraya', 'Helpdesk Agent Palangkaraya'] as $jabatan)
        {
            DB::table('tb_struktur_organisasi')->insert([
                'nama'          => $jabatan,
                'nama_jabatan'  => $jabatan,
                'level_jabatan' => 'UJI',
                'sub_unit'      => 'Branch Palangkaraya',
            ]);
        }

        $chart               = StrukturOrganisasiModel::chart();
        $koordinatorHelpdesk = $chart['divisions'][0]['tim']->firstWhere('nama', 'Koordinator Helpdesk');

        $this->assertSame(['Manager Branch', 'Project Manager'], array_column($chart['divisions'], 'nama'));
        $this->assertSame(2, $chart['totalMembers']);
        $this->assertCount(1, $koordinatorHelpdesk['anggota']);
        $this->assertSame('Helpdesk', $koordinatorHelpdesk['bawahan']['nama']);
        $this->assertCount(1, $koordinatorHelpdesk['bawahan']['anggota']);
    }
}
