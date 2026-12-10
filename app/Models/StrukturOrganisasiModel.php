<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StrukturOrganisasiModel
{
    private const PM_PATTERN = '/\bPM\b|Project Manager/i';

    private const BRANCH_MANAGER_PATTERN = '/Mgr Branch Palangkaraya|Manager Branch Palangkaraya|Branch Manager Palangkaraya/i';

    private const PM_TEAMS = ['Drafter', 'Surveyor'];

    private const BRANCH_TEAMS = [
        'Officer 1',
        'Officer 3',
        'Korlap',
        'Koordinator Pihak Ke 3',
        'Koordinator Helpdesk',
        'Staff',
    ];

    private const SUBORDINATE_TEAMS = ['Koordinator Helpdesk' => 'Helpdesk'];

    private const WIDE_TEAM_SHARE = 0.25;

    public static function chart()
    {
        $visibleMembers = DB::table('tb_struktur_organisasi')
            ->select('nama', 'nama_jabatan', 'level_jabatan', 'sub_unit')
            ->orderBy('id')
            ->get()
            ->reject(fn ($member) => self::isTechnician($member))
            ->values();

        $divisions = [
            self::division('Manager Branch', $visibleMembers, self::BRANCH_MANAGER_PATTERN, self::BRANCH_TEAMS),
            self::division('Project Manager', $visibleMembers, self::PM_PATTERN, self::PM_TEAMS),
        ];

        return [
            'divisions'    => $divisions,
            'totalMembers' => collect($divisions)->sum('jumlah'),
        ];
    }

    private static function division(string $name, Collection $members, string $leaderPattern, array $teamNames)
    {
        $leaders          = self::matchingPosition($members, $leaderPattern);
        $teams            = collect($teamNames)->map(fn ($teamName) => self::team($members, $teamName));
        $teamMembersTotal = $teams->sum('jumlah');

        return [
            'nama'     => $name,
            'pimpinan' => $leaders,
            'jumlah'   => $leaders->count() + $teamMembersTotal,
            'tim'      => $teams->map(fn ($team) => [
                ...$team,
                'lebar' => $team['jumlah'] > $teamMembersTotal * self::WIDE_TEAM_SHARE,
            ]),
        ];
    }

    private static function team(Collection $members, string $teamName)
    {
        $teamMembers     = $members->filter(fn ($member) => stripos(trim((string) $member->nama_jabatan), $teamName) === 0)->values();
        $subordinateName = self::SUBORDINATE_TEAMS[$teamName] ?? null;
        $subordinateTeam = $subordinateName ? self::team($members, $subordinateName) : null;

        return [
            'nama'    => $teamName,
            'anggota' => $teamMembers,
            'bawahan' => $subordinateTeam,
            'jumlah'  => $teamMembers->count() + ($subordinateTeam['jumlah'] ?? 0),
        ];
    }

    private static function isTechnician(object $member)
    {
        return stripos(trim((string) $member->nama_jabatan), 'Teknisi')     === 0
            || strcasecmp(trim((string) $member->level_jabatan), 'TEKNISI') === 0;
    }

    private static function matchingPosition(Collection $members, string $positionPattern)
    {
        return $members->filter(fn ($member) => preg_match($positionPattern, (string) $member->nama_jabatan))->values();
    }
}
