<?php

namespace App\Http\Controllers;

use App\Models\AlertRule;
use App\Models\Meter;
use App\Models\Reading;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KesehatanController extends Controller
{
    public function __invoke(Request $r): View
    {
        $meters = Meter::ordered();
        $meter = Meter::pick($r->query('meter'));
        $meterId = $meter?->id ?? 0;
        $last = Reading::where('meter_id', $meterId)->orderByDesc('measured_at')->first();
        $s = DB::selectOne(
            "select count(*) as n, avg(signal_quality) as q_avg, min(signal_quality) as q_min,
                    avg(time_ratio) as t_avg, min(time_ratio) as t_min, max(time_ratio) as t_max,
                    count(*) filter (where error_code is not null and error_code <> 0) as errs
             from readings where meter_id = ? and measured_at >= ?",
            [$meterId, now()->subDay()->utc()->format('Y-m-d H:i:s')]
        );
        $rules = AlertRule::orderBy('id')->get()->map(function ($rule) use ($meterId) {
            $rule->open_count = DB::table('alerts')->where('rule_id', $rule->id)
                ->where('meter_id', $meterId)->whereNull('closed_at')->count();

            return $rule;
        });

        $param = function (string $code, string $k, $d) {
            $rule = AlertRule::where('code', $code)->first();
            $p = $rule ? (is_array($rule->params) ? $rule->params : (json_decode((string) $rule->params, true) ?: [])) : [];

            return $p[$k] ?? $d;
        };
        $limits = [
            'q' => (float) $param('signal_q', 'batas', 50),
            'weak' => $param('weak_signal', 'batas', null),
            'trMin' => (float) $param('time_ratio', 'min', 95),
            'trMax' => (float) $param('time_ratio', 'max', 105),
        ];

        return view('kesehatan', compact('meters', 'meter', 'limits', 'last', 's', 'rules'));
    }
}
