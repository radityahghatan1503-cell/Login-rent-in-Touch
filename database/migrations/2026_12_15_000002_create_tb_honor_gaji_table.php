<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel tb_honor_gaji: pencatatan honor/gaji staff (akun tb_users role staff) dan supir (tb_supir) per tenant.
 *
 * tb_users / tb_supir / tb_tenant dibuat dari SQL ERD di luar migrasi, sehingga tipe kolom kuncinya
 * dibaca dulu dari database agar foreign key pasti cocok (INT vs BIGINT, signed vs unsigned).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_honor_gaji')
            || ! Schema::hasTable('tb_tenant')
            || ! Schema::hasTable('tb_users')
            || ! Schema::hasTable('tb_supir')) {
            return;
        }

        $tipeTenant = $this->tipeKolom('tb_tenant', 'id_tenant');
        $tipeUser = $this->tipeKolom('tb_users', 'id_user');
        $tipeSupir = $this->tipeKolom('tb_supir', 'id_supir');

        Schema::create('tb_honor_gaji', function (Blueprint $table) use ($tipeTenant, $tipeUser, $tipeSupir) {
            $table->id('id_honor');

            $this->kolomKunci($table, 'id_tenant', $tipeTenant);
            $this->kolomKunci($table, 'id_user', $tipeUser, true);
            $this->kolomKunci($table, 'id_supir', $tipeSupir, true);

            $table->enum('jenis_penerima', ['staff', 'supir']);
            // Salinan nama saat dicatat, supaya riwayat tetap terbaca walau akun/supir berubah.
            $table->string('nama_penerima', 100);
            $table->enum('jenis', ['honor', 'gaji'])->default('gaji');

            $table->unsignedTinyInteger('periode_bulan');
            $table->unsignedSmallInteger('periode_tahun');

            $table->decimal('gaji_pokok', 12, 2)->default(0);
            $table->decimal('tunjangan', 12, 2)->default(0);
            $table->decimal('potongan', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            $table->enum('status', ['belum_dibayar', 'dibayar'])->default('belum_dibayar');
            $table->date('tanggal_bayar')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('id_tenant')->references('id_tenant')->on('tb_tenant')->cascadeOnDelete();
            $table->foreign('id_user')->references('id_user')->on('tb_users')->nullOnDelete();
            $table->foreign('id_supir')->references('id_supir')->on('tb_supir')->nullOnDelete();
            $table->index(['id_tenant', 'periode_tahun', 'periode_bulan'], 'tb_honor_gaji_periode_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_honor_gaji');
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
    private function kolomKunci(Blueprint $table, string $nama, string $tipe, bool $nullable = false): void
    {
        $unsigned = str_contains($tipe, 'unsigned');

        $kolom = match (true) {
            str_starts_with($tipe, 'bigint') => $unsigned ? $table->unsignedBigInteger($nama) : $table->bigInteger($nama),
            str_starts_with($tipe, 'mediumint') => $unsigned ? $table->unsignedMediumInteger($nama) : $table->mediumInteger($nama),
            str_starts_with($tipe, 'smallint') => $unsigned ? $table->unsignedSmallInteger($nama) : $table->smallInteger($nama),
            default => $unsigned ? $table->unsignedInteger($nama) : $table->integer($nama),
        };

        if ($nullable) {
            $kolom->nullable();
        }
    }
};
