<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Register sinyal upstream/downstream converter bernilai mentah hingga ribuan
 * (mis. 3764). decimal(5,2) hanya muat sampai 999.99, sehingga pesan bisa gagal
 * disimpan. Diperlebar menjadi decimal(8,2).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE readings ALTER COLUMN signal_up TYPE decimal(8,2)');
        DB::statement('ALTER TABLE readings ALTER COLUMN signal_down TYPE decimal(8,2)');
    }

    public function down(): void
    {
        // Tidak dipersempit lagi: nilai besar yang sudah tersimpan akan membuatnya gagal.
    }
};
