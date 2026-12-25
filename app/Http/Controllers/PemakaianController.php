<?php

namespace App\Http\Controllers;

use App\Models\Meter;
use App\Models\Setting;
use App\Models\UsageWindow;
use App\Services\WindowService;
use App\Support\Display;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;

class PemakaianController extends Controller
{
    public function index(Request $r, WindowService $svc): View
    {
        $tz = $svc->tz();
        $tab = $r->query('tab') === 'rentang' ? 'rentang' : 'jendela';
        $meters = Meter::ordered();
        $meter = Meter::pick($r->query('meter'));

        $windows = UsageWindow::where('meter_id', $meter?->id ?? 0)->orderByDesc('window_start_at')->simplePaginate(15)->withQueryString();

        [$defStart, $defEnd] = $svc->boundsFor(now($tz)->subDay()->startOfDay());
        $from = $r->query('from', $defStart->format('Y-m-d\TH:i'));
        $to = $r->query('to', $defEnd->format('Y-m-d\TH:i'));

        $result = null;
        $error = null;
        $a = $b = null;

        if ($tab === 'rentang' && $r->filled('from') && $r->filled('to')) {
            try {
                $a = Carbon::parse($from, $tz);
                $b = Carbon::parse($to, $tz);
            } catch (\Throwable) {
                $error = __('Please enter a valid date and time.');
            }
            if (!$error && $b->lte($a)) {
                $error = __('The end must be after the start.');
            } elseif (!$error && $a->diffInDays($b) > 31) {
                $error = __('The range can be at most 31 days.');
            }
            if (!$error) {
                $result = $svc->compute($meter?->id ?? 0, $a, $b);
            }
        }

        $exportFrom = $r->query('xf', now($tz)->subDays(30)->format('Y-m-d'));
        $exportTo = $r->query('xt', now($tz)->format('Y-m-d'));

        $windowStart = (string) Setting::read('window_start', '09:00');

        // Grafik volume per hari (halaman ini, lama → baru); klik batang = rincian per jam
        $days = $windows->getCollection()->reverse()->values()->map(fn ($w) => [
            'label' => Display::local($w->window_start_at)->translatedFormat('j M'),
            'v' => $w->volume_m3 === null ? null : (float) $w->volume_m3,
            'tip' => Display::short($w->window_start_at) . ' – ' . Display::short($w->window_end_at) . ' · ' . Display::quality($w->quality)[1],
            'dim' => $w->quality !== 'complete',
            'href' => route('pemakaian', ['meter' => $meter?->id, 'day' => $w->window_start_at->timestamp]) . '#hours',
        ])->all();

        // Rincian per jam untuk satu hari (?day=awal jendela, unix)
        $hours = null;
        $dayStart = null;
        if (ctype_digit((string) $r->query('day'))) {
            $dayStart = Carbon::createFromTimestamp((int) $r->query('day'), $tz);
            $loc = app()->getLocale();
            $hours = array_map(function ($b) use ($tz, $loc) {
                $t = Carbon::createFromTimestamp($b['t'], $tz)->locale($loc);

                return ['label' => $t->format('H'), 'v' => $b['v'], 'tip' => $t->translatedFormat('j M H:i') . '–' . $t->copy()->addHour()->format('H:i'), 'dim' => false];
            }, $svc->buckets($meter?->id ?? 0, $dayStart, 3600, 24));
        }

        return view('pemakaian', compact('tz', 'meters', 'meter', 'tab', 'windows', 'days', 'hours', 'dayStart', 'from', 'to', 'result', 'error', 'a', 'b', 'exportFrom', 'exportTo', 'windowStart'));
    }

    public function export(Request $r, WindowService $svc)
    {
        $tz = $svc->tz();
        $r->validate([
            'xf' => ['required', 'date_format:Y-m-d'],
            'xt' => ['required', 'date_format:Y-m-d', 'after_or_equal:xf'],
        ], [
            'xf.required' => __('Please choose a start date.'),
            'xt.required' => __('Please choose an end date.'),
            'xf.date_format' => __('Please enter the start date as YYYY-MM-DD.'),
            'xt.date_format' => __('Please enter the end date as YYYY-MM-DD.'),
            'xt.after_or_equal' => __('The end date must be on or after the start date.'),
        ]);
        $from = Carbon::parse($r->query('xf'), $tz)->startOfDay();
        $to = Carbon::parse($r->query('xt'), $tz)->endOfDay();

        $meter = Meter::pick($r->query('meter'));
        $rows = UsageWindow::where('meter_id', $meter?->id ?? 0)
            ->where('window_start_at', '>=', $from)
            ->where('window_start_at', '<=', $to)
            ->orderBy('window_start_at')
            ->get();

        $name = 'daily-usage_' . ($meter ? \Illuminate\Support\Str::slug($meter->code) . '_' : '') . $from->format('Ymd') . '_' . $to->format('Ymd') . '.csv';

        return Response::streamDownload(function () use ($rows, $tz, $meter) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Meter', 'Start', 'End', 'Volume (m3)', 'Status'], ';');
            foreach ($rows as $w) {
                fputcsv($out, [
                    $meter?->name,
                    $w->window_start_at->copy()->setTimezone($tz)->format('Y-m-d H:i'),
                    $w->window_end_at->copy()->setTimezone($tz)->format('Y-m-d H:i'),
                    number_format((float) $w->volume_m3, 3, ',', ''),
                    Display::quality($w->quality)[1],
                ], ';');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
