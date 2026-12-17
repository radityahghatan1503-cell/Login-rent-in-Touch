<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // NIK dan KTP tidak lagi dikumpulkan pada form pemesanan; SIM opsional jika memakai sopir.
        // Pastikan kolom terkait bersifat nullable agar insert tanpa data tersebut tidak error.
        if (! Schema::hasTable('tb_pelanggan')) {
            return;
        }

        $driver = DB::getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        $defaults = [
            'nik' => 'VARCHAR(20)',
            'foto_ktp' => 'VARCHAR(255)',
            'no_sim' => 'VARCHAR(30)',
            'foto_sim' => 'VARCHAR(255)',
        ];

        foreach ($defaults as $kolom => $fallbackTipe) {
            if (! Schema::hasColumn('tb_pelanggan', $kolom)) {
                continue;
            }

            $info = DB::selectOne('SHOW COLUMNS FROM `tb_pelanggan` WHERE Field = ?', [$kolom]);
            $tipe = $info?->Type ?? $fallbackTipe;

            DB::statement("ALTER TABLE `tb_pelanggan` MODIFY `{$kolom}` {$tipe} NULL DEFAULT NULL");
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan ke NOT NULL agar baris dengan nilai NULL tidak membuat rollback gagal.
    }
};
