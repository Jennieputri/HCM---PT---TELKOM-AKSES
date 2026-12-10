<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_absen') || Schema::hasColumn('tb_absen', 'keterangan_admin'))
        {
            return;
        }

        Schema::table('tb_absen', function (Blueprint $table)
        {
            $table->text('keterangan_admin')->nullable()->after('keterangan');
        });
    }

    public function down(): void
    {
        Schema::table('tb_absen', function (Blueprint $table)
        {
            $table->dropColumn('keterangan_admin');
        });
    }
};
