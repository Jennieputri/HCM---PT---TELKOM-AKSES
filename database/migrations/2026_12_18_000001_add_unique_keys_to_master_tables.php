<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const UNIQUE_COLUMNS = [
        'tb_employee' => 'nik',
        'tb_role'     => 'name',
        'tb_position' => 'name',
    ];

    public function up(): void
    {
        foreach (self::UNIQUE_COLUMNS as $tableName => $columnName)
        {
            Schema::table($tableName, function (Blueprint $table) use ($columnName)
            {
                $table->unique($columnName);
            });
        }
    }

    public function down(): void
    {
        foreach (self::UNIQUE_COLUMNS as $tableName => $columnName)
        {
            Schema::table($tableName, function (Blueprint $table) use ($columnName)
            {
                $table->dropUnique([$columnName]);
            });
        }
    }
};
