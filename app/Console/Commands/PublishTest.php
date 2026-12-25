<?php

namespace App\Console\Commands;

use App\Models\Meter;
use App\Models\Reading;
use Illuminate\Console\Command;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class PublishTest extends Command
{
    protected $signature = 'flowmon:publish-test {count=1}';

    protected $description = 'Mengirim pesan contoh berformat R40A (sensorDatas) untuk semua meter aktif (hanya untuk uji lokal)';

    public function handle(): int
    {
        $cfg = config('flowmon.mqtt');
        $count = max(1, (int) $this->argument('count'));
        $meters = Meter::active();
        if ($meters->isEmpty()) {
            $this->error('Tidak ada meter aktif. Tambahkan meter di Settings → Meters.');

            return self::FAILURE;
        }

        // Lanjutkan totalizer dari pembacaan terakhir tiap meter
        $totals = [];
        foreach ($meters as $i => $m) {
            $last = Reading::where('meter_id', $m->id)->orderByDesc('measured_at')->first();
            $totals[$m->id] = $last && $last->pos_total !== null ? (float) $last->pos_total : 321440.0 + $i * 1000;
        }

        $client = new MqttClient($cfg['host'], $cfg['port'], 'flowmon-test-publisher');
        $settings = (new ConnectionSettings())
            ->setUsername($cfg['test_username'])
            ->setPassword($cfg['test_password']);
        $client->connect($settings, true);

        for ($i = 0; $i < $count; $i++) {
            $items = [];
            foreach ($meters->values() as $n => $m) {
                $flow = 142.6 - $n * 40.5;
                $totals[$m->id] += $flow / 3600 * 60; // ±1 menit aliran
                $int = (int) floor($totals[$m->id]);
                $values = [
                    'flow_rate' => $flow,
                    'velocity' => round($flow / 200, 3),
                    'pos_int' => $int,
                    'pos_frac' => round($totals[$m->id] - $int, 6),
                    'neg_int' => 1,
                    'neg_frac' => 0.2,
                    'time_ratio' => 100.3,
                    'step_q' => (3 << 8) | (87 - $n * 5),
                    'error_code' => 0,
                    'signal_up' => (int) round(94.7 * 40.95), // mentah 0–4095, seperti R40A
                    'signal_down' => (int) round(94.6 * 40.95),
                ];
                foreach ((array) $m->mapping as $col => $spec) {
                    if (!isset($values[$col]) || !is_string($spec) || $spec === '') {
                        continue;
                    }
                    $div = preg_match('/\/(\d+(?:\.\d+)?)$/', $spec, $x) ? (float) $x[1] : 1.0;
                    $flag = preg_replace('/\/\d+(?:\.\d+)?$/', '', $spec);
                    // Sinyal sudah berupa nilai mentah register; kolom lain dikalikan pembagi di pemetaan
                    $raw = in_array($col, \App\Services\MessageParser::SIGNAL_COLUMNS, true) ? $values[$col] : $values[$col] * $div;
                    $items[] = ['value' => (string) $raw, 'flag' => $flag, 'status' => '1'];
                }
            }
            $payload = json_encode(['sensorDatas' => $items, 'time' => (string) time()]);
            $client->publish('r40a/flowmeter', $payload, 0);
            $this->info("Terkirim ({$meters->count()} meter): {$payload}");
            if ($i < $count - 1) {
                sleep(1);
            }
        }
        $client->disconnect();

        return self::SUCCESS;
    }
}
