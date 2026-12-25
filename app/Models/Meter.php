<?php

namespace App\Models;

use App\Services\MessageParser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu converter flow meter di jalur RS485. Pemetaan (mapping) menentukan
 * titik mana di pesan R40A yang milik meter ini, mis. {"flow_rate": "REG21020"}.
 */
class Meter extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'mapping' => 'array',
            'enabled' => 'boolean',
        ];
    }

    /** @return Collection<int, Meter> */
    public static function ordered(): Collection
    {
        return static::orderBy('sort')->orderBy('id')->get();
    }

    /** @return Collection<int, Meter> */
    public static function active(): Collection
    {
        return static::where('enabled', true)->orderBy('sort')->orderBy('id')->get();
    }

    /** Meter yang dipilih lewat ?meter=, atau meter aktif pertama. */
    public static function pick(mixed $id): ?self
    {
        if (is_numeric($id) && ($m = static::find((int) $id))) {
            return $m;
        }

        return static::where('enabled', true)->orderBy('sort')->orderBy('id')->first()
            ?? static::orderBy('sort')->orderBy('id')->first();
    }

    /**
     * Saran pemetaan untuk meter ke-$n bila di R40A memakai alamat mapping manual:
     * blok 32-bit mulai 21000 + (n-1)*20, blok 16-bit mulai 20001 + (n-1)*10.
     * Pembagi seperti "/10" disalin dari $like (pemetaan meter lain) bila ada.
     */
    public static function suggestMapping(int $n, ?array $like = null): array
    {
        $o32 = ($n - 1) * 20;
        $o16 = ($n - 1) * 10;
        $map = [];
        foreach (MessageParser::BLIIOT_DEFAULT as $col => $flag) {
            $reg = (int) substr($flag, 3);
            $suffix = isset($like[$col]) && is_string($like[$col]) && preg_match('/^REG\d+(\/.+)$/', $like[$col], $m) ? $m[1] : '';
            $map[$col] = 'REG' . ($reg + ($reg >= 21000 ? $o32 : $o16)) . $suffix;
        }

        return $map;
    }

    /**
     * Saran untuk meter baru: blok alamat pertama yang belum dipakai meter mana pun,
     * dengan kode "M{n}" yang belum dipakai. @return array{n:int, code:string, mapping:array}
     */
    public static function suggestNew(): array
    {
        $meters = static::ordered();
        $taken = $meters->flatMap(fn(self $m) => array_map(
            fn($v) => is_string($v) ? preg_replace('/\/.*$/', '', $v) : null,
            array_values((array) $m->mapping)
        ))->filter()->all();
        $like = (array) $meters->first(fn(self $m) => collect((array) $m->mapping)->contains(fn($v) => is_string($v) && str_starts_with($v, 'REG')))?->mapping;

        for ($n = 1; $n <= 48; $n++) {
            $map = self::suggestMapping($n, $like);
            $flags = array_map(fn($v) => preg_replace('/\/.*$/', '', $v), array_values($map));
            if (!array_intersect($flags, $taken)) {
                break;
            }
        }
        $codes = $meters->pluck('code')->all();
        $k = $n;
        while (in_array('M' . $k, $codes, true)) {
            $k++;
        }

        return ['n' => $n, 'code' => 'M' . $k, 'mapping' => $map];
    }

    /** Pesan dari topik lain tidak dibaca untuk meter ini (bila topik diisi). */
    public function acceptsTopic(string $topic): bool
    {
        return $this->topic === null || $this->topic === '' || $this->topic === $topic;
    }

    public function label(): string
    {
        return $this->name . ($this->enabled ? '' : ' (off)');
    }
}
