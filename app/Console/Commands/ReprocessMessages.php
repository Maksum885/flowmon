<?php

namespace App\Console\Commands;

use App\Models\MqttMessage;
use App\Services\MessageReceiver;
use App\Services\WindowService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ReprocessMessages extends Command
{
    protected $signature = 'flowmon:reprocess
        {--status=diabaikan,gagal : Status yang diproses ulang, pisahkan dengan koma}
        {--since= : Hanya pesan yang diterima sejak waktu ini (waktu lokal, mis. "2026-12-24 16:00")}
        {--until= : Hanya pesan yang diterima sampai waktu ini (waktu lokal)}';

    protected $description = 'Proses ulang pesan MQTT yang sebelumnya diabaikan atau gagal';

    public function handle(MessageReceiver $receiver, WindowService $windows): int
    {
        $statuses = array_filter(explode(',', (string) $this->option('status')));
        $q = MqttMessage::whereIn('status', $statuses);

        foreach (['since' => '>=', 'until' => '<='] as $opt => $op) {
            $v = $this->option($opt);
            if ($v === null || $v === '') {
                continue;
            }
            try {
                $q->where('received_at', $op, Carbon::parse($v, $windows->tz())->utc());
            } catch (\Throwable) {
                $this->error("Format waktu --{$opt} tidak dikenali: {$v}");

                return self::FAILURE;
            }
        }

        $n = 0;
        $q->orderBy('id')->chunkById(500, function ($rows) use ($receiver, &$n) {
            foreach ($rows as $m) {
                $receiver->process($m);
                $n++;
            }
        });

        $this->info("{$n} pesan diproses ulang.");

        return self::SUCCESS;
    }
}
