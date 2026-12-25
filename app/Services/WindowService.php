<?php

namespace App\Services;

use App\Models\Meter;
use App\Models\Reading;
use App\Models\Setting;
use App\Models\UsageWindow;
use Carbon\Carbon;

class WindowService
{
    public const CALC_VERSION = 1;

    public function __construct(private WindowCalculator $calc) {}

    public function tz(): string
    {
        return config('app.display_timezone', 'Asia/Jakarta');
    }

    /** Jendela 24 jam yang BERAKHIR pada tanggal lokal $day di jam mulai pengaturan. */
    public function boundsFor(Carbon $day): array
    {
        [$h, $m] = array_map('intval', explode(':', (string) Setting::read('window_start', '09:00')));
        $end = Carbon::create($day->year, $day->month, $day->day, $h, $m, 0, $this->tz());

        return [$end->copy()->subDay(), $end];
    }

    public function compute(int $meterId, Carbon $start, Carbon $end): array
    {
        $rows = Reading::query()
            ->where('meter_id', $meterId)
            ->whereBetween('measured_at', [
                $start->copy()->subHour()->utc(),
                $end->copy()->addHour()->utc(),
            ])
            ->orderBy('measured_at')
            ->get(['measured_at', 'pos_total', 'neg_total', 'flow_rate']);

        $readings = $rows->map(fn($r) => [
            't' => $r->measured_at->getTimestamp(),
            'pos' => $r->pos_total === null ? null : (float) $r->pos_total,
            'neg' => $r->neg_total === null ? null : (float) $r->neg_total,
            'flow' => $r->flow_rate === null ? null : (float) $r->flow_rate,
        ])->all();

        return $this->calc->compute($readings, $start->getTimestamp(), $end->getTimestamp());
    }

    /**
     * Volume bersih (maju − balik) per potongan waktu, mis. per jam.
     * Satu kueri untuk seluruh rentang; tiap potongan dihitung dengan kalkulator yang sama
     * seperti jendela harian. Potongan yang belum dimulai tidak disertakan.
     *
     * @return array<int, array{t: int, v: ?float}>
     */
    public function buckets(int $meterId, Carbon $start, int $stepSec, int $n): array
    {
        $end = $start->copy()->addSeconds($stepSec * $n);
        $rows = Reading::query()
            ->where('meter_id', $meterId)
            ->whereBetween('measured_at', [$start->copy()->subHour()->utc(), $end->copy()->addHour()->utc()])
            ->orderBy('measured_at')
            ->get(['measured_at', 'pos_total', 'neg_total', 'flow_rate']);
        $readings = $rows->map(fn($r) => [
            't' => $r->measured_at->getTimestamp(),
            'pos' => $r->pos_total === null ? null : (float) $r->pos_total,
            'neg' => $r->neg_total === null ? null : (float) $r->neg_total,
            'flow' => $r->flow_rate === null ? null : (float) $r->flow_rate,
        ])->all();

        $out = [];
        $now = now()->getTimestamp();
        $times = array_column(array_filter($readings, fn($x) => $x['pos'] !== null), 't');
        $first = $times ? min($times) : null;
        $last = $times ? max($times) : null;
        for ($i = 0; $i < $n; $i++) {
            $a = $start->getTimestamp() + $i * $stepSec;
            if ($a >= $now) {
                break;
            }
            // Potongan yang terpotong awal/akhir data dihitung dari pembacaan yang ada
            $a2 = $first !== null ? max($a, $first) : $a;
            $b2 = $last !== null ? min($a + $stepSec, $last) : $a + $stepSec;
            $v = null;
            if ($first !== null && $b2 > $a2) {
                $r = $this->calc->compute($readings, $a2, $b2);
                $v = $r['volume_m3'] === null ? null : (float) $r['volume_m3'];
            }
            $out[] = ['t' => $a, 'v' => $v];
        }

        return $out;
    }

    /** Volume bersih sejak $start sampai pembacaan terakhir (hari yang sedang berjalan). */
    public function running(int $meterId, Carbon $start): ?float
    {
        $last = Reading::where('meter_id', $meterId)->whereNotNull('pos_total')->max('measured_at');
        if (!$last || Carbon::parse($last)->lte($start)) {
            return null;
        }
        $from = $start->copy();
        $before = Reading::where('meter_id', $meterId)->whereNotNull('pos_total')->where('measured_at', '<=', $start->copy()->utc())->exists();
        if (!$before) {
            // Data baru mulai setelah awal hari: hitung dari pembacaan pertama
            $from = Carbon::parse(Reading::where('meter_id', $meterId)->whereNotNull('pos_total')->where('measured_at', '>', $start->copy()->utc())->min('measured_at'));
        }
        $v = $this->compute($meterId, $from, Carbon::parse($last))['volume_m3'];

        return $v === null ? null : (float) $v;
    }

    public function store(int $meterId, Carbon $start, Carbon $end): UsageWindow
    {
        $r = $this->compute($meterId, $start, $end);
        $startUtc = $start->copy()->utc();
        $existing = UsageWindow::where('meter_id', $meterId)->where('window_start_at', $startUtc)->first();

        // Jendela yang sudah punya hasil tidak ditimpa oleh no_data
        if ($r['quality'] === 'no_data' && $existing && $existing->quality !== 'no_data') {
            return $existing;
        }

        return UsageWindow::updateOrCreate(
            ['meter_id' => $meterId, 'window_start_at' => $startUtc],
            [
                'window_end_at' => $end->copy()->utc(),
                'volume_m3' => $r['volume_m3'],
                'pos_delta_m3' => $r['pos_delta_m3'],
                'neg_delta_m3' => $r['neg_delta_m3'],
                'integrated_m3' => $r['integrated_m3'],
                'quality' => $r['quality'],
                'flags' => $r['flags'] ?: new \stdClass(),
                'reading_count' => $r['reading_count'],
                'max_gap_seconds' => $r['max_gap_seconds'],
                'max_gap_start_at' => $r['max_gap_start_at'] === null
                    ? null
                    : Carbon::createFromTimestampUTC($r['max_gap_start_at']),
                'calc_version' => self::CALC_VERSION,
                'calculated_at' => now()->utc(),
            ]
        );
    }

    /** Hitung ulang $days jendela terakhir yang sudah selesai, untuk setiap meter aktif. Mengembalikan jumlah jendela. */
    public function recalcRecent(int $days = 3): int
    {
        $today = now($this->tz())->startOfDay();
        $total = 0;
        foreach (Meter::active() as $meter) {
            // Hari sebelum meter pernah mengirim data tidak dihitung (meter baru tidak langsung "no data")
            $first = Reading::where('meter_id', $meter->id)->min('measured_at');
            if ($first === null) {
                continue;
            }
            $first = Carbon::parse($first, 'UTC');
            $done = 0;
            for ($i = 0; $i <= $days && $done < $days; $i++) {
                [$start, $end] = $this->boundsFor($today->copy()->subDays($i));
                if ($end->isFuture()) {
                    continue;
                }
                if ($end->lte($first)) {
                    break;
                }
                $this->store($meter->id, $start, $end);
                $done++;
            }
            $total += $done;
        }

        return $total;
    }
}
