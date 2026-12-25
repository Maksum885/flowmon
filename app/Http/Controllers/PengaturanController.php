<?php

namespace App\Http\Controllers;

use App\Models\AlertRule;
use App\Models\Meter;
use App\Models\Setting;
use App\Services\MessageParser;
use App\Support\AlertRuleCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    private function get(string $key, mixed $default = null): mixed
    {
        $s = Setting::find($key);

        return $s ? $s->value : $default;
    }

    private function put(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value, 'updated_at' => now()]);
    }

    private function params(AlertRule $r): array
    {
        return is_array($r->params) ? $r->params : (json_decode((string) $r->params, true) ?: []);
    }

    public const TABS = ['general', 'meters', 'alerts', 'account', 'advanced'];

    public function index(Request $r): View
    {
        $tab = in_array($r->query('tab'), self::TABS, true) ? $r->query('tab') : 'general';
        $meters = Meter::ordered();
        $s = Meter::suggestNew();
        $data = [
            'tab' => $tab,
            'windowStart' => $this->get('window_start', '09:00'),
            'netAcc' => (bool) $this->get('net_acc_check_enabled', false),
            'meters' => $meters,
            'newMeter' => [
                'code' => $s['code'],
                'name' => 'Flow meter ' . substr($s['code'], 1),
                'sort' => $s['n'],
                'mapping' => $this->json($s['mapping']),
            ],
            'rules' => AlertRule::orderBy('id')->get()->map(function ($r) {
                $r->p = $this->params($r);

                return $r;
            }),
        ];

        return view('pengaturan', $data);
    }

    public static function json(mixed $v): string
    {
        return json_encode((object) (is_array($v) ? $v : []), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Saves the "General" section (day start time) and/or the "Advanced"
     * section (Net Acc cross-check). Only submitted fields change.
     */
    public function umum(Request $r): RedirectResponse
    {
        $d = $r->validate([
            'window_start' => ['sometimes', 'required', 'date_format:H:i'],
        ], [
            'window_start.required' => __('Please enter a start time.'),
            'window_start.date_format' => __('Please enter the time as HH:MM, for example 09:00.'),
        ]);
        if ($r->has('net_acc')) {
            $this->put('net_acc_check_enabled', $r->boolean('net_acc'));
        }
        if ($r->has('window_start')) {
            $this->put('window_start', $d['window_start']);

            return redirect()->route('pengaturan', ['tab' => 'general'])
                ->with('status', __('Day start time saved. It applies to days calculated from now on.'));
        }

        return redirect()->route('pengaturan', ['tab' => 'advanced'])->with('status', __('Advanced settings saved.'));
    }

    public function meterStore(Request $r): RedirectResponse
    {
        return $this->saveMeter($r, new Meter());
    }

    public function meterUpdate(Request $r, Meter $meter): RedirectResponse
    {
        return $this->saveMeter($r, $meter);
    }

    /** Simpan meter baru atau perubahan meter. Pemetaan dicek supaya tidak bentrok dengan meter lain. */
    private function saveMeter(Request $r, Meter $meter): RedirectResponse
    {
        $bag = $meter->exists ? 'meter' . $meter->id : 'meterNew';
        $v = validator($r->all(), [
            'code' => ['required', 'string', 'max:16', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('meters', 'code')->ignore($meter->id)],
            'name' => ['required', 'string', 'max:100'],
            'topic' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
            'mapping' => ['required', 'string'],
        ], [
            'code.required' => __('Please enter a short code, for example M2.'),
            'code.regex' => __('The code may only contain letters, numbers, "-" and "_".'),
            'code.unique' => __('Another meter already uses this code.'),
            'name.required' => __('Please enter a name.'),
            'mapping.required' => __('Please enter the mapping.'),
        ]);
        $map = json_decode(trim((string) $r->input('mapping')), true);
        $v->after(function ($v) use ($map, $meter, $r) {
            if (!is_array($map) || array_is_list($map) && $map !== []) {
                $v->errors()->add('mapping', 'The mapping must be a JSON object, for example {"flow_rate": "REG21020"}.');

                return;
            }
            $allowed = [...MessageParser::COLUMNS, 'measured_at'];
            foreach ($map as $col => $flag) {
                if (!in_array($col, $allowed, true)) {
                    $v->errors()->add('mapping', "Unknown field \"{$col}\". Allowed: " . implode(', ', $allowed) . '.');

                    return;
                }
                if (!is_string($flag)) {
                    $v->errors()->add('mapping', "The value for \"{$col}\" must be text, for example \"REG21020\".");

                    return;
                }
            }
            if (!$r->boolean('enabled') && $meter->exists) {
                return;
            }
            // Titik yang sama tidak boleh dibaca oleh dua meter aktif
            $mine = $this->flags($map);
            foreach (Meter::where('enabled', true)->where('id', '<>', $meter->id ?? 0)->get() as $other) {
                $clash = array_intersect($mine, $this->flags((array) $other->mapping));
                if ($clash) {
                    $v->errors()->add('mapping', __('Already used by :name: :regs. Each meter needs its own registers.', ['name' => $other->name, 'regs' => implode(', ', $clash)]));

                    return;
                }
            }
        });
        if ($v->fails()) {
            return redirect()->route('pengaturan', ['tab' => 'meters'])->withErrors($v, $bag)->withInput();
        }

        $meter->fill([
            'code' => strtoupper((string) $r->input('code')),
            'name' => trim((string) $r->input('name')),
            'topic' => trim((string) $r->input('topic')) ?: null,
            'sort' => $r->filled('sort') ? (int) $r->input('sort') : (int) ($meter->sort ?? ((int) Meter::max('sort') + 1)),
            'mapping' => $map,
            'enabled' => $meter->exists ? $r->boolean('enabled') : true,
        ])->save();

        return redirect()->route('pengaturan', ['tab' => 'meters'])->with('status', __(':name saved.', ['name' => $meter->name]));
    }

    /** Nama titik (tanpa pembagi "/10") yang dipakai pemetaan; measured_at tidak dihitung. */
    private function flags(array $map): array
    {
        $out = [];
        foreach ($map as $col => $spec) {
            if ($col === 'measured_at' || !is_string($spec) || trim($spec) === '') {
                continue;
            }
            $out[] = preg_replace('/\/\d+(?:\.\d+)?$/', '', trim($spec));
        }

        return array_values(array_unique($out));
    }

    public function alert(Request $r): RedirectResponse
    {
        foreach ((array) $r->input('rules', []) as $id => $row) {
            $rule = AlertRule::find($id);
            if (!$rule) {
                continue;
            }
            $count = (int) ($row['count'] ?? $rule->consecutive_count ?? 1);
            $params = $this->params($rule);
            foreach (AlertRuleCatalog::fields($rule->code) as [$k]) {
                $v = $row['p'][$k] ?? null;
                if ($v === null || $v === '') {
                    if ($rule->code === 'weak_signal') {
                        $params[$k] = null;
                    }
                } elseif (is_numeric($v)) {
                    $params[$k] = $v + 0;
                }
            }
            DB::table('alert_rules')->where('id', $rule->id)->update([
                'enabled' => isset($row['enabled']),
                'consecutive_count' => max(1, min(100, $count)),
                'params' => json_encode((object) $params),
            ]);
        }

        return redirect()->route('pengaturan', ['tab' => 'alerts'])->with('status', __('Alert rules saved.'));
    }

    public function sandi(Request $r): RedirectResponse
    {
        $d = $r->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ], [
            'current_password.required' => __('Please enter your current password.'),
            'current_password.current_password' => __('Your current password is incorrect.'),
            'password.required' => __('Please enter a new password.'),
            'password.min' => __('The new password must be at least 10 characters.'),
            'password.confirmed' => __('The two new passwords do not match.'),
        ]);

        $r->user()->update(['password' => Hash::make($d['password'])]);

        return redirect()->route('pengaturan', ['tab' => 'account'])->with('status', __('Password changed.'));
    }
}
