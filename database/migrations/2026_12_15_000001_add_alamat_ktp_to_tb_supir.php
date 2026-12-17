<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah data identitas supir: alamat, nomor KTP (NIK), dan foto KTP.
 * Kolom dibuat nullable agar data supir lama tetap valid; form mewajibkannya saat supir diubah/ditambah.
 * tb_supir dibuat dari SQL ERD di luar migrasi, jadi tiap kolom dicek dulu sebelum ditambahkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_supir')) {
            return;
        }

        Schema::table('tb_supir', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_supir', 'alamat')) {
                $table->text('alamat')->nullable();
            }
            if (! Schema::hasColumn('tb_supir', 'no_ktp')) {
                $table->string('no_ktp', 16)->nullable();
            }
            if (! Schema::hasColumn('tb_supir', 'foto_ktp')) {
                $table->string('foto_ktp')->nullable();
            }
        });

        // NIK unik per tenant (beberapa baris NULL tetap diperbolehkan).
        Schema::table('tb_supir', function (Blueprint $table) {
            $table->unique(['id_tenant', 'no_ktp'], 'tb_supir_tenant_no_ktp_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_supir')) {
            return;
        }

        Schema::table('tb_supir', function (Blueprint $table) {
            $table->dropUnique('tb_supir_tenant_no_ktp_unique');
        });

        Schema::table('tb_supir', function (Blueprint $table) {
            foreach (['alamat', 'no_ktp', 'foto_ktp'] as $kolom) {
                if (Schema::hasColumn('tb_supir', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
