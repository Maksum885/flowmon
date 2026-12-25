<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kekuatan sinyal kini disimpan dalam skala layar converter (0–99.9).
 * Pembacaan lama yang masih berupa nilai mentah register (0–4095, jadi > 100)
 * dibagi 40.95. Pemetaan meter yang menulis "/40.95" sendiri dibersihkan,
 * karena konversi kini otomatis.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['signal_up', 'signal_down'] as $col) {
            DB::statement("UPDATE readings SET {$col} = round({$col} / 40.95, 2) WHERE {$col} > 100");
        }

        foreach (DB::table('meters')->get(['id', 'mapping']) as $m) {
            $map = json_decode((string) $m->mapping, true);
            if (!is_array($map)) {
                continue;
            }
            $changed = false;
            foreach (['signal_up', 'signal_down'] as $col) {
                if (isset($map[$col]) && is_string($map[$col]) && preg_match('/^(.+)\/40\.95$/', $map[$col], $x)) {
                    $map[$col] = $x[1];
                    $changed = true;
                }
            }
            if ($changed) {
                DB::table('meters')->where('id', $m->id)->update(['mapping' => json_encode($map)]);
            }
        }
    }

    public function down(): void
    {
        // Nilai mentah asli tidak disimpan; konversi tidak dibalik.
    }
};
