<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // NIK tidak lagi dikumpulkan pada form pemesanan. Kolom dipertahankan
        // (data lama tetap aman) tetapi dibuat nullable agar insert tanpa NIK tidak error.
        if (Schema::hasTable('tb_pelanggan') && Schema::hasColumn('tb_pelanggan', 'nik')) {
            DB::statement('ALTER TABLE tb_pelanggan MODIFY nik VARCHAR(20) NULL DEFAULT NULL');
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan ke NOT NULL agar baris tanpa NIK tidak membuat rollback gagal.
    }
};
