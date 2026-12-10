<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthModel extends Authenticatable
{
    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_PENDING = 2;

    public const STATUS_REJECTED = 3;

    public const ROLE_USER = 'User';

    public const ROLE_HCM = 'HCM';

    public const SYSTEM_ROLES = [self::ROLE_USER, self::ROLE_HCM];

    protected $table = 'tb_employee';

    protected $fillable = [
        'role_id',
        'nik',
        'no_ktp',
        'name',
        'password',
        'status',
    ];

    protected $casts = [
        'must_change_password' => 'boolean',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public static function findByNik($nik)
    {
        return self::select('id', 'role_id', 'nik', 'name', 'password', 'must_change_password', 'status')
            ->where('nik', $nik)
            ->first();
    }

    public static function isNikRegistered($nik)
    {
        return self::where('nik', $nik)->exists();
    }

    public static function register($nik, $no_ktp, $name, $password)
    {
        return self::create([
            'role_id'  => DB::table('tb_role')
                ->where('name', self::ROLE_USER)
                ->value('id'),
            'nik'      => $nik,
            'no_ktp'   => $no_ktp,
            'name'     => $name,
            'password' => Hash::make($password),
            'status'   => self::STATUS_PENDING,
        ]);
    }

    public function changePassword(string $newPassword)
    {
        $this->forceFill([
            'password'             => Hash::make($newPassword),
            'must_change_password' => false,
            'updated_by'           => $this->id,
        ])->save();
    }

    public function isActive()
    {
        return (int) $this->status === self::STATUS_ACTIVE;
    }

    public function isHcm()
    {
        return once(fn () => DB::table('tb_role')->where('id', $this->role_id)->value('name') === self::ROLE_HCM);
    }
}
