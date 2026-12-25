<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\AlertRule;
use App\Models\Meter;
use App\Models\Reading;
use App\Models\UsageWindow;
use App\Services\WindowService;
use App\Support\Display;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $r, WindowService $svc): View
    {
        $tz = $svc->tz();
        $now = now($tz);
        $meters = Meter::ordered();
        $meter = Meter::pick($r->query('meter'));
        $meterId = $meter?->id ?? 0;
        $last = Reading::where('meter_id', $meterId)->orderByDesc('measured_at')->first();

        // Jendela berjalan: yang berakhir pada jam mulai berikutnya
        [$start, $end] = $svc->boundsFor($now->copy()->startOfDay());
        if ($end->isPast()) {
            [$start, $end] = $svc->boundsFor($now->copy()->addDay()->startOfDay());
        }
        $runningVolume = null;
        if ($last && $last->measured_at->gt($start)) {
            $runningVolume = $svc->running($meterId, $start);
        }

        // Ringkasan semua meter aktif (hanya ditampilkan bila lebih dari satu)
        $overview = [];
        $active = $meters->where('enabled', true);
        if ($active->count() > 1) {
            foreach ($active as $m) {
                $l = $m->id === $meterId ? $last : Reading::where('meter_id', $m->id)->orderByDesc('measured_at')->first();
                $vol = null;
                if ($m->id === $meterId) {
                    $vol = $runningVolume;
                } elseif ($l && $l->measured_at->gt($start)) {
                    $vol = $svc->running($m->id, $start);
                }
                $a = $l ? max(0, now()->timestamp - $l->measured_at->timestamp) : null;
                $overview[] = [
                    'meter' => $m,
                    'last' => $l,
                    'volume' => $vol,
                    'online' => $a !== null && $a <= 300,
                    'ageText' => Display::ago($a),
                ];
            }
        }
        $elapsed = max(0, min(86400, $now->timestamp - $start->timestamp));
        $progress = (int) round($elapsed / 864);
        $elapsedText = '';
        $endDay = match (true) {
            $end->isSameDay($now) => __('today'),
            $end->isSameDay($now->copy()->addDay()) => __('tomorrow'),
            default => $end->copy()->locale(app()->getLocale())->translatedFormat('j M'),
        };
        $windowEndLabel = __('Ends :day :time', ['day' => $endDay, 'time' => $end->format('H:i')]);

        // Jendela terakhir yang sudah dihitung
        $done = UsageWindow::where('meter_id', $meterId)->orderByDesc('window_start_at')->first();

        // Umur data terakhir
        $age = $last ? max(0, now()->timestamp - $last->measured_at->timestamp) : null;
        $online = $age !== null && $age <= 300;
        $ageText = Display::ago($age);

        // Kesehatan meter: daftar cek dengan batas dari aturan alert
        $param = function (string $code, string $k, $d) {
            $rule = AlertRule::where('code', $code)->first();
            $p = $rule ? (is_array($rule->params) ? $rule->params : (json_decode((string) $rule->params, true) ?: [])) : [];

            return $p[$k] ?? $d;
        };
        $qMin = (float) $param('signal_q', 'batas', 50);
        $trMin = (float) $param('time_ratio', 'min', 95);
        $trMax = (float) $param('time_ratio', 'max', 105);
        $checks = [];
        if ($last) {
            $checks[] = [__('Data arriving'), $online ? 'ok' : 'bad', __('Last data :ago', ['ago' => $ageText])];
            $q = $last->signal_quality;
            $checks[] = [__('Signal quality'), $q === null ? 'info' : ((float) $q >= $qMin ? 'ok' : 'warn'),
                $q === null ? __('Not reported') : Display::num($q, 0) . ' (' . __('alert below :v', ['v' => Display::num($qMin, 0)]) . ')'];
            $tr = $last->time_ratio;
            $checks[] = [__('Time ratio'), $tr === null ? 'info' : (((float) $tr >= $trMin && (float) $tr <= $trMax) ? 'ok' : 'warn'),
                $tr === null ? __('Not reported') : Display::num($tr, 1, '%') . ' (' . __('normal') . ' ' . Display::num($trMin, 0) . '–' . Display::num($trMax, 0) . ' %)'];
            $checks[] = [__('Error code'), $last->error_code === null ? 'info' : ((int) $last->error_code === 0 ? 'ok' : 'bad'),
                $last->error_code === null ? __('Not reported') : ((int) $last->error_code === 0 ? __('No error') : __('Code') . ' ' . $last->error_code)];
        }
        $healthOk = $checks && collect($checks)->every(fn($c) => $c[1] !== 'bad' && $c[1] !== 'warn');

        // Air keluar per jam sejak awal hari ini (volume bersih = maju − balik)
        $loc = app()->getLocale();
        $hourly = array_map(function ($b) use ($tz, $loc, $now) {
            $t = Carbon::createFromTimestamp($b['t'], $tz)->locale($loc);
            $isNow = $b['t'] + 3600 > $now->timestamp;

            return [
                'label' => $t->format('H'),
                'v' => $b['v'],
                'tip' => $t->format('H:i') . '–' . $t->copy()->addHour()->format('H:i') . ($isNow ? ' (' . __('in progress') . ')' : ''),
                'dim' => $isNow,
            ];
        }, $svc->buckets($meterId, $start, 3600, 24));
        $thisHour = $hourly ? end($hourly)['v'] : null;

        // 14 hari terakhir + hari ini
        $past = UsageWindow::where('meter_id', $meterId)->where('window_start_at', '<', $start->copy()->utc())
            ->orderByDesc('window_start_at')->limit(14)->get()->reverse()->values();
        $daily = $past->map(fn($w) => [
            'label' => Display::local($w->window_start_at)->translatedFormat('j M'),
            'v' => $w->volume_m3 === null ? null : (float) $w->volume_m3,
            'tip' => Display::short($w->window_start_at) . ' – ' . Display::short($w->window_end_at) . ' · ' . Display::quality($w->quality)[1],
            'dim' => $w->quality !== 'complete',
            'href' => route('pemakaian', ['meter' => $meterId, 'day' => $w->window_start_at->timestamp]),
        ])->all();
        $daily[] = [
            'label' => __('Today'),
            'v' => $runningVolume,
            'tip' => __('Today') . ' (' . __('in progress') . ')',
            'dim' => true,
            'href' => null,
        ];
        $last7 = $past->slice(-7)->pluck('volume_m3')->filter(fn($v) => $v !== null)->map(fn($v) => (float) $v);
        $avg7 = $last7->count() ? $last7->avg() : null;
        $yesterday = $past->last();
        $netTotal = $last && $last->pos_total !== null ? (float) $last->pos_total - (float) ($last->neg_total ?? 0) : null;
        // Alert aktif: belum dilihat atau masih berlangsung
        $alertQuery = Alert::where(fn($q) => $q->whereNull('closed_at')->orWhereNull('seen_at'));
        $alertTotal = (clone $alertQuery)->count();
        $alerts = $alertQuery->with(['rule', 'window', 'meter'])->orderByDesc('opened_at')->limit(3)->get();

        return view('ringkasan', compact(
            'tz',
            'now',
            'meters',
            'meter',
            'overview',
            'last',
            'start',
            'end',
            'runningVolume',
            'progress',
            'elapsedText',
            'windowEndLabel',
            'done',
            'age',
            'online',
            'ageText',
            'healthOk',
            'checks',
            'hourly',
            'thisHour',
            'daily',
            'avg7',
            'yesterday',
            'netTotal',
            'alerts',
            'alertTotal'
        ));
    }
}
