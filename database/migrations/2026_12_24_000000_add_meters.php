<?php

use App\Services\MessageParser;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-meter: satu R40A membaca beberapa converter (daisy chain RS485).
 * Setiap pembacaan, jendela harian, dan alert kini milik satu meter.
 * Data lama otomatis menjadi milik meter 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meters', function (Blueprint $t) {
            $t->id();
            $t->string('code', 16)->unique();
            $t->string('name', 100);
            $t->string('topic')->nullable();
            $t->jsonb('mapping')->default(DB::raw("'{}'::jsonb"));
            $t->boolean('enabled')->default(true);
            $t->smallInteger('sort')->default(0);
            $t->timestampsTz();
        });

        // Meter 1 mewarisi pemetaan lama (pengaturan mqtt_mapping)
        $old = json_decode((string) DB::table('settings')->where('key', 'mqtt_mapping')->value('value'), true);
        $old = is_array($old) ? array_filter($old, 'is_string') : [];
        $sample = DB::table('mqtt_messages')->where('status', 'ok')->orderByDesc('id')->value('payload');
        $plainJson = $sample !== null && !str_contains((string) $sample, 'sensorDatas');
        $base = $plainJson
            ? array_combine(MessageParser::COLUMNS, MessageParser::COLUMNS)
            : MessageParser::BLIIOT_DEFAULT;

        $meterId = DB::table('meters')->insertGetId([
            'code' => 'M1',
            'name' => 'Flow meter 1',
            'mapping' => json_encode(array_merge($base, $old)),
            'enabled' => true,
            'sort' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // readings: unik per (meter, waktu)
        Schema::table('readings', function (Blueprint $t) {
            $t->foreignId('meter_id')->nullable()->after('id')->constrained('meters')->restrictOnDelete();
        });
        DB::table('readings')->update(['meter_id' => $meterId]);
        DB::statement('ALTER TABLE readings ALTER COLUMN meter_id SET NOT NULL');
        Schema::table('readings', function (Blueprint $t) {
            $t->dropUnique(['measured_at']);
            $t->unique(['meter_id', 'measured_at']);
        });

        // usage_windows: unik per (meter, awal jendela)
        Schema::table('usage_windows', function (Blueprint $t) {
            $t->foreignId('meter_id')->nullable()->after('id')->constrained('meters')->restrictOnDelete();
        });
        DB::table('usage_windows')->update(['meter_id' => $meterId]);
        DB::statement('ALTER TABLE usage_windows ALTER COLUMN meter_id SET NOT NULL');
        Schema::table('usage_windows', function (Blueprint $t) {
            $t->dropUnique(['window_start_at']);
            $t->unique(['meter_id', 'window_start_at']);
        });

        // alerts: satu alert terbuka per aturan + meter + jendela
        Schema::table('alerts', function (Blueprint $t) {
            $t->foreignId('meter_id')->nullable()->after('rule_id')->constrained('meters')->cascadeOnDelete();
        });
        DB::table('alerts')->update(['meter_id' => $meterId]);
        DB::statement('DROP INDEX IF EXISTS alerts_open_unique');
        DB::statement('CREATE UNIQUE INDEX alerts_open_unique ON alerts (rule_id, COALESCE(meter_id, 0), COALESCE(window_id, 0)) WHERE closed_at IS NULL');
    }

    public function down(): void
    {
        $first = DB::table('meters')->orderBy('sort')->orderBy('id')->value('id');
        if ($first !== null) {
            DB::table('alerts')->where('meter_id', '<>', $first)->delete();
            DB::table('usage_windows')->where('meter_id', '<>', $first)->delete();
            DB::table('readings')->where('meter_id', '<>', $first)->delete();
        }

        DB::statement('DROP INDEX IF EXISTS alerts_open_unique');
        DB::statement('CREATE UNIQUE INDEX alerts_open_unique ON alerts (rule_id, COALESCE(window_id, 0)) WHERE closed_at IS NULL');
        Schema::table('alerts', fn (Blueprint $t) => $t->dropConstrainedForeignId('meter_id'));

        Schema::table('usage_windows', function (Blueprint $t) {
            $t->dropUnique(['meter_id', 'window_start_at']);
            $t->dropConstrainedForeignId('meter_id');
            $t->unique('window_start_at');
        });
        Schema::table('readings', function (Blueprint $t) {
            $t->dropUnique(['meter_id', 'measured_at']);
            $t->dropConstrainedForeignId('meter_id');
            $t->unique('measured_at');
        });

        Schema::dropIfExists('meters');
    }
};
