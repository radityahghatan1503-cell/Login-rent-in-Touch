<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah tingkat kondisi baru. Nilai lama ('lecet', 'rusak') tetap dipertahankan
        // agar data pengembalian yang sudah ada tetap valid dan tidak diubah.
        if (Schema::hasTable('tb_pengembalian') && Schema::hasColumn('tb_pengembalian', 'kondisi_mobil')) {
            DB::statement(
                "ALTER TABLE tb_pengembalian MODIFY kondisi_mobil "
                . "ENUM('baik','lecet','rusak','lecet_ringan','rusak_ringan','rusak_berat') NOT NULL DEFAULT 'baik'"
            );
        }
    }

    public function down(): void
    {
        // Tidak dipersempit kembali agar baris dengan nilai baru tidak membuat rollback gagal.
    }
};
