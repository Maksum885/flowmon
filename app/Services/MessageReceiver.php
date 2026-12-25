<?php

namespace App\Services;

use App\Models\MqttMessage;
use App\Models\Meter;
use App\Models\Reading;
use Carbon\Carbon;

class MessageReceiver
{
    public function __construct(private MessageParser $parser) {}

    public function handle(string $topic, string $payload, ?Carbon $receivedAt = null): void
    {
        $receivedAt = ($receivedAt ?? now())->copy()->utc();
        // Buang byte yang tidak bisa disimpan PostgreSQL
        $topic = str_replace("\0", '', mb_scrub($topic));
        $payload = str_replace("\0", '', mb_scrub($payload));

        try {
            $message = MqttMessage::create([
                'received_at' => $receivedAt,
                'topic' => $topic,
                'payload' => $payload,
                'status' => 'baru',
            ]);
        } catch (\Throwable) {
            $this->spool($topic, $payload, $receivedAt);

            return;
        }

        $this->process($message);
    }

    /**
     * Satu pesan R40A bisa berisi data beberapa meter. Pesan dibaca sekali per
     * meter aktif memakai pemetaan meter itu; setiap meter menghasilkan
     * pembacaannya sendiri. Status "ok" bila minimal satu meter tersimpan.
     */
    public function process(MqttMessage $message): void
    {
        try {
            $meters = Meter::active()->filter(fn(Meter $m) => $m->acceptsTopic((string) $message->topic));
            if ($meters->isEmpty()) {
                $this->finish($message, 'diabaikan', 'No active meter for this topic');

                return;
            }
            $single = $meters->count() === 1;
            $receivedAt = Carbon::parse($message->received_at);

            $saved = 0;
            $notes = [];
            foreach ($meters as $meter) {
                $note = $this->processFor($meter, $message, $receivedAt, $saved);
                if ($note !== null) {
                    $notes[] = $single ? $note : "{$meter->code}: {$note}";
                }
            }

            $error = $notes ? mb_substr(implode(' | ', $notes), 0, 500) : null;
            $this->finish($message, $saved > 0 ? 'ok' : 'diabaikan', $error);
        } catch (\Throwable $e) {
            $this->finish($message, 'gagal', mb_substr($e->getMessage(), 0, 500));
        }
    }

    /** Simpan pembacaan satu meter. Mengembalikan catatan bila tidak tersimpan. */
    private function processFor(Meter $meter, MqttMessage $message, Carbon $receivedAt, int &$saved): ?string
    {
        try {
            $attrs = $this->parser->parse($message->payload, (array) $meter->mapping, $receivedAt, false);
        } catch (\InvalidArgumentException $e) {
            if ($e->getMessage() === 'Isi pesan bukan JSON yang valid') {
                throw $e;
            }

            return $e->getMessage();
        }

        if ($attrs === null) {
            return $this->parser->ignoreReason ?? 'No meter values found in the message';
        }

        $attrs['measured_at'] = $attrs['measured_at']->copy()->utc()->format('Y-m-d H:i:s');
        $attrs['message_id'] = $message->id;
        $attrs['meter_id'] = $meter->id;

        if (Reading::insertOrIgnore([$attrs]) > 0) {
            $saved++;

            return null;
        }

        // R40A memecah data menjadi beberapa pesan (maks. ±11 titik per pesan) dengan waktu yang sama:
        // lengkapi pembacaan yang sudah ada dengan nilai yang belum terisi.
        $existing = Reading::where('meter_id', $meter->id)->where('measured_at', $attrs['measured_at'])->first();
        $fill = [];
        foreach ([...MessageParser::INTS, ...MessageParser::FLOATS] as $col) {
            if ($attrs[$col] !== null && $existing && $existing->getAttribute($col) === null) {
                $fill[$col] = $attrs[$col];
            }
        }
        if (!$existing || !$fill) {
            return 'Duplicate: a reading with the same time already exists';
        }
        Reading::where('id', $existing->id)->update($fill);
        $saved++;

        return null;
    }

    private function finish(MqttMessage $message, string $status, ?string $error): void
    {
        $message->update(['status' => $status, 'error' => $error, 'processed_at' => now()->utc()]);
    }

    private function spoolPath(): string
    {
        return storage_path('app/spool/mqtt.jsonl');
    }

    private function spool(string $topic, string $payload, Carbon $at): void
    {
        $path = $this->spoolPath();
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        $line = json_encode(
            ['topic' => $topic, 'payload' => $payload, 'at' => $at->toIso8601String()],
            JSON_INVALID_UTF8_SUBSTITUTE
        );
        file_put_contents($path, $line . "\n", FILE_APPEND | LOCK_EX);
    }

    /** Proses ulang pesan dari file cadangan. Mengembalikan jumlah baris yang dicoba. */
    public function replaySpool(): int
    {
        $path = $this->spoolPath();
        if (!is_file($path)) {
            return 0;
        }
        $work = $path . '.' . getmypid() . '.work';
        if (!@rename($path, $work)) {
            return 0;
        }
        $n = 0;
        foreach (file($work, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $row = json_decode($line, true);
            if (!is_array($row)) {
                continue;
            }
            $this->handle($row['topic'], $row['payload'], Carbon::parse($row['at']));
            $n++;
        }
        @unlink($work);

        return $n;
    }
}
