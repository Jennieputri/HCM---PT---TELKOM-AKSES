<?php

use App\Database\SchemaSync;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SchemaSync::table('tb_employee', [
            'no_ktp' => fn (Blueprint $table) => $table->string('no_ktp', 16)->nullable(),
        ]);

        SchemaSync::table('tb_struktur_organisasi', [
            'id'            => fn (Blueprint $table) => $table->bigIncrements('id'),
            'nama'          => fn (Blueprint $table) => $table->string('nama', 150)->index('idx_struktur_nama'),
            'nama_jabatan'  => fn (Blueprint $table) => $table->string('nama_jabatan', 200)->index('idx_struktur_jabatan'),
            'level_jabatan' => fn (Blueprint $table) => $table->string('level_jabatan', 50)->index('idx_struktur_level'),
            'sub_unit'      => fn (Blueprint $table) => $table->string('sub_unit', 150)->index('idx_struktur_sub_unit'),
            'atasan_id'     => function (Blueprint $table)
            {
                $table->unsignedBigInteger('atasan_id')->nullable()->index('idx_struktur_atasan');
                $table->foreign('atasan_id', 'fk_tb_struktur_atasan')->references('id')->on('tb_struktur_organisasi')->nullOnDelete();
            },
            'created_at'    => fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
            'updated_at'    => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
        ]);
    }

    public function down(): void
    {
    }
};
