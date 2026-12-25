<?php

namespace Tests\Feature;

use App\Models\MqttMessage;
use App\Services\MessageParser;
use App\Services\MessageReceiver;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Satu pesan R40A berisi data dua meter: setiap meter mendapat pembacaannya sendiri. */
class MultiMeterReceiverTest extends TestCase
{
    private int $m1;
    private int $m2;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('meters', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('topic')->nullable();
            $t->json('mapping')->nullable();
            $t->boolean('enabled')->default(true);
            $t->smallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('mqtt_messages', function (Blueprint $t) {
            $t->id();
            $t->timestamp('received_at');
            $t->string('topic');
            $t->text('payload');
            $t->string('status', 16)->default('baru');
            $t->text('error')->nullable();
            $t->timestamp('processed_at')->nullable();
        });
        Schema::create('readings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('meter_id');
            $t->foreignId('message_id')->nullable();
            $t->timestamp('measured_at');
            foreach ([...MessageParser::INTS, ...MessageParser::FLOATS] as $c) {
                $t->float($c)->nullable();
            }
            $t->unique(['meter_id', 'measured_at']);
        });

        $this->m1 = DB::table('meters')->insertGetId([
            'code' => 'M1', 'name' => 'Flow meter 1', 'sort' => 1,
            'mapping' => json_encode(MessageParser::BLIIOT_DEFAULT),
        ]);
        $this->m2 = DB::table('meters')->insertGetId([
            'code' => 'M2', 'name' => 'Flow meter 2', 'sort' => 2,
            'mapping' => json_encode(\App\Models\Meter::suggestMapping(2)),
        ]);
    }

    private function send(array $points, string $topic = 'r40a/flowmeter'): MqttMessage
    {
        $items = [];
        foreach ($points as $flag => $v) {
            $items[] = is_array($v) ? ['flag' => $flag] + $v : ['value' => (string) $v, 'flag' => $flag, 'status' => '1'];
        }
        app(MessageReceiver::class)->handle($topic, json_encode(['sensorDatas' => $items, 'time' => '1794500845']), Carbon::now());

        return MqttMessage::orderByDesc('id')->first();
    }

    public function test_one_message_gives_one_reading_per_meter(): void
    {
        $msg = $this->send([
            'REG21000' => '142.6', 'REG21004' => '321442', 'REG20001' => '855',
            'REG21020' => '55.5', 'REG21024' => '1200', 'REG20011' => '858',
        ]);

        $this->assertSame('ok', $msg->status);
        $this->assertNull($msg->error);
        $r1 = DB::table('readings')->where('meter_id', $this->m1)->first();
        $r2 = DB::table('readings')->where('meter_id', $this->m2)->first();
        $this->assertEquals(142.6, $r1->flow_rate);
        $this->assertEquals(321442, $r1->pos_int);
        $this->assertEquals(55.5, $r2->flow_rate);
        $this->assertEquals(1200, $r2->pos_int);
        $this->assertEquals(90, $r2->signal_quality);
    }

    public function test_meter_two_not_responding_still_saves_meter_one_and_notes_it(): void
    {
        $msg = $this->send([
            'REG21000' => '142.6', 'REG21004' => '321442',
            'REG21020' => ['value' => '0', 'status' => '0'],
        ]);

        $this->assertSame('ok', $msg->status);
        $this->assertSame('M2: Pembacaan gagal: meter tidak merespons', $msg->error);
        $this->assertSame(1, DB::table('readings')->count());
        $this->assertSame('M2: Meter not responding (read failed)', \App\Support\Display::messageReason($msg->error));
    }

    public function test_split_messages_with_same_time_are_merged_into_one_reading(): void
    {
        // R40A mengirim ±11 titik per pesan: meter 1 terbagi di dua pesan dengan waktu sama
        $first = $this->send(['REG21000' => '0', 'REG21002' => '0', 'REG21004' => '13214', 'REG20001' => '861']);
        $second = $this->send(['REG21006' => '0.973325', 'REG21008' => '0', 'REG21010' => '-0.003456', 'REG21012' => '100.04']);
        $again = $this->send(['REG21006' => '0.973325']);

        $this->assertSame('ok', $first->status);
        $this->assertSame('ok', $second->status);
        $this->assertSame('diabaikan', $again->status);
        $rows = DB::table('readings')->where('meter_id', $this->m1)->get();
        $this->assertCount(1, $rows);
        $this->assertEquals(13214, $rows[0]->pos_int);
        $this->assertEqualsWithDelta(0.973325, $rows[0]->pos_frac, 1e-6);
        $this->assertEqualsWithDelta(100.04, $rows[0]->time_ratio, 1e-6);
        $this->assertEquals(93, $rows[0]->signal_quality);
    }

    public function test_disabled_meter_is_not_read(): void
    {
        DB::table('meters')->where('id', $this->m2)->update(['enabled' => false]);
        $msg = $this->send(['REG21000' => '142.6', 'REG21020' => '55.5']);

        $this->assertSame('ok', $msg->status);
        $this->assertSame(0, DB::table('readings')->where('meter_id', $this->m2)->count());
    }

    public function test_meter_with_topic_only_reads_that_topic(): void
    {
        DB::table('meters')->where('id', $this->m2)->update(['topic' => 'site/meter2']);
        $this->send(['REG21000' => '142.6', 'REG21020' => '55.5'], 'r40a/flowmeter');

        $this->assertSame(1, DB::table('readings')->count());
        $this->assertSame($this->m1, (int) DB::table('readings')->value('meter_id'));
    }

    public function test_suggested_mapping_for_meter_two(): void
    {
        $this->assertSame([
            'flow_rate' => 'REG21020', 'velocity' => 'REG21022', 'pos_int' => 'REG21024', 'pos_frac' => 'REG21026',
            'neg_int' => 'REG21028', 'neg_frac' => 'REG21030', 'time_ratio' => 'REG21032',
            'step_q' => 'REG20011', 'error_code' => 'REG20012', 'signal_up' => 'REG20013', 'signal_down' => 'REG20014',
        ], \App\Models\Meter::suggestMapping(2));
        $this->assertSame(MessageParser::BLIIOT_DEFAULT, \App\Models\Meter::suggestMapping(1));
    }

    public function test_suggestion_keeps_dividers_of_other_meters(): void
    {
        $like = \App\Services\MessageParser::BLIIOT_DEFAULT;
        $like['signal_up'] = 'REG20003/10';

        $s = \App\Models\Meter::suggestMapping(2, $like);
        $this->assertSame('REG20013/10', $s['signal_up']);
        $this->assertSame('REG21020', $s['flow_rate']);
    }

    public function test_new_meter_suggestion_takes_first_free_block(): void
    {
        // M1 + M2 memakai blok 1 dan 2: saran berikutnya blok 3 / M3
        $this->assertSame(['n' => 3, 'code' => 'M3'], array_intersect_key(\App\Models\Meter::suggestNew(), ['n' => 0, 'code' => 0]));

        // Tukar posisi: meter lama dipindah ke blok 2 dan diberi kode M2, meter M2 lama dihapus
        DB::table('meters')->where('id', $this->m2)->delete();
        DB::table('meters')->where('id', $this->m1)->update(['code' => 'M2', 'mapping' => json_encode(\App\Models\Meter::suggestMapping(2))]);
        $s = \App\Models\Meter::suggestNew();
        $this->assertSame(1, $s['n']);
        $this->assertSame('M1', $s['code']);
        $this->assertSame('REG21000', $s['mapping']['flow_rate']);
    }
}
