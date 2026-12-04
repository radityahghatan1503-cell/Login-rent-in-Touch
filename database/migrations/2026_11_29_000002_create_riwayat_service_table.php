<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel riwayat_service: catatan servis tiap mobil (relasi ke tb_mobil).
 *
 * tb_mobil / tb_tenant dibuat dari SQL ERD di luar migrasi, sehingga tipe kolom kuncinya
 * dibaca dulu dari database agar foreign key pasti cocok (INT vs BIGINT, signed vs unsigned).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('riwayat_service') || ! Schema::hasTable('tb_mobil')) {
            return;
        }

        $tipeMobil = $this->tipeKolom('tb_mobil', 'id_mobil');
        $tipeTenant = $this->tipeKolom('tb_tenant', 'id_tenant');

        Schema::create('riwayat_service', function (Blueprint $table) use ($tipeMobil, $tipeTenant) {
            $table->id('id_service');

            $this->kolomKunci($table, 'id_tenant', $tipeTenant);
            $this->kolomKunci($table, 'id_mobil', $tipeMobil);

            $table->date('tanggal_service');
            $table->string('jenis_service', 100);
            $table->text('deskripsi')->nullable();
            $table->string('bengkel', 100)->nullable();
            $table->unsignedInteger('kilometer')->nullable();
            $table->decimal('biaya', 12, 2)->default(0);
            $table->timestamps();

            $table->foreign('id_mobil')->references('id_mobil')->on('tb_mobil')->cascadeOnDelete();
            $table->foreign('id_tenant')->references('id_tenant')->on('tb_tenant')->cascadeOnDelete();
            $table->index(['id_mobil', 'tanggal_service']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_service');
    }

    /** Ambil COLUMN_TYPE (mis. "bigint(20) unsigned") dari information_schema MySQL/MariaDB. */
    private function tipeKolom(string $tabel, string $kolom): string
    {
        $row = DB::selectOne(
            'SELECT COLUMN_TYPE AS tipe FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$tabel, $kolom]
        );

        return strtolower($row->tipe ?? 'bigint unsigned');
    }

    /** Buat kolom kunci asing dengan tipe yang sama persis dengan kolom yang dirujuk. */
    private function kolomKunci(Blueprint $table, string $nama, string $tipe): void
    {
        $unsigned = str_contains($tipe, 'unsigned');

        match (true) {
            str_starts_with($tipe, 'bigint') => $unsigned ? $table->unsignedBigInteger($nama) : $table->bigInteger($nama),
            str_starts_with($tipe, 'mediumint') => $unsigned ? $table->unsignedMediumInteger($nama) : $table->mediumInteger($nama),
            str_starts_with($tipe, 'smallint') => $unsigned ? $table->unsignedSmallInteger($nama) : $table->smallInteger($nama),
            default => $unsigned ? $table->unsignedInteger($nama) : $table->integer($nama),
        };
    }
};
