<?php

namespace Tests\Unit;

use App\Services\MessageParser;
use Carbon\Carbon;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BliiotParserTest extends TestCase
{
    private function pesan(array $nilai, string $waktu = '1794500845'): string
    {
        $items = [];
        foreach ($nilai as $flag => $v) {
            $items[] = ['value' => (string) $v, 'flag' => $flag, 'status' => '1'];
        }

        return json_encode(['sensorDatas' => $items, 'time' => $waktu]);
    }

    public function test_pesan_r40a_dipetakan_dengan_benar(): void
    {
        $r = (new MessageParser)->parse($this->pesan([
            'REG21000' => '142.6',
            'REG21004' => '321442',
            'REG20001' => '855',
            'REG20002' => '0',
        ]), [], Carbon::now());

        $this->assertSame(142.6, $r['flow_rate']);
        $this->assertSame(321442, $r['pos_int']);
        $this->assertSame(3, $r['working_step']);
        $this->assertSame(87, $r['signal_quality']);
        $this->assertSame(1794500845, $r['measured_at']->timestamp);
    }

    public function test_semua_nol_tanpa_status_diabaikan_dengan_alasan(): void
    {
        $p = new MessageParser;
        $json = '{"sensorDatas":[{"value":"0","flag":"REG21000"},{"value":"0","flag":"REG20001"}],"time":"1794500845"}';
        $this->assertNull($p->parse($json, [], Carbon::now()));
        $this->assertNotNull($p->ignoreReason);
    }

    public function test_sinyal_mentah_r40a_otomatis_ke_skala_layar(): void
    {
        $p = new MessageParser;
        $r = $p->parse($this->pesan(['REG20003' => '3879', 'REG20004' => '3881', 'REG21000' => '1']), [], Carbon::now());
        $this->assertEqualsWithDelta(94.73, $r['signal_up'], 0.01);
        $this->assertEqualsWithDelta(94.77, $r['signal_down'], 0.01);

        // Pembagi yang ditulis sendiri tetap dipakai; "/1" berarti tanpa konversi
        $r = $p->parse($this->pesan(['REG20003' => '3879', 'REG21000' => '1']), ['signal_up' => 'REG20003/1'], Carbon::now());
        $this->assertSame(3879.0, $r['signal_up']);
    }

    public function test_nol_berstatus_terbaca_tetap_disimpan(): void
    {
        // Pecahan pesan R40A bisa berisi hanya nilai nol yang sah (mis. totalizer balik = 0)
        $r = (new MessageParser)->parse($this->pesan(['REG21008' => '0', 'REG21010' => '0']), [], Carbon::now());
        $this->assertSame(0, $r['neg_int']);
        $this->assertSame(0.0, $r['neg_frac']);
    }

    public function test_pesan_io_diabaikan_tanpa_alasan(): void
    {
        $p = new MessageParser;
        $json = '{"sensorDatas":[{"switcher":"0","flag":"DI1"},{"value":"0","flag":"COUNT1"}],"time":"1"}';
        $this->assertNull($p->parse($json, [], Carbon::now()));
        $this->assertNull($p->ignoreReason);
    }

    public function test_pembagi_pada_pemetaan(): void
    {
        $r = (new MessageParser)->parse($this->pesan(['REG20003' => '708', 'REG21000' => '1']), ['signal_up' => 'REG20003/10'], Carbon::now());
        $this->assertEqualsWithDelta(70.8, $r['signal_up'], 1e-9);
    }

    public function test_titik_berstatus_nol_dibuang(): void
    {
        $json = json_encode(['sensorDatas' => [
            ['value' => '999', 'flag' => 'REG21000', 'status' => '0'],
            ['value' => '0.7', 'flag' => 'REG21002', 'status' => '1'],
        ], 'time' => '1794500845']);
        $r = (new MessageParser)->parse($json, [], Carbon::now());
        $this->assertNull($r['flow_rate']);
        $this->assertSame(0.7, $r['velocity']);
    }

    public function test_json_biasa_tetap_didukung(): void
    {
        $r = (new MessageParser)->parse('{"flow_rate":142.6,"pos_int":10}', [], Carbon::now());
        $this->assertSame(142.6, $r['flow_rate']);
    }

    public function test_json_rusak_melempar_galat(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MessageParser)->parse('bukan json', [], Carbon::now());
    }

    public function test_mode_ketat_hanya_membaca_titik_yang_dipetakan(): void
    {
        $pesan = $this->pesan([
            'REG21000' => '142.6', 'REG21004' => '321442', 'REG20001' => '855',
            'REG21020' => '55.5', 'REG21024' => '1200', 'REG20011' => '858',
        ]);
        $m2 = ['flow_rate' => 'REG21020', 'pos_int' => 'REG21024', 'step_q' => 'REG20011'];

        $r = (new MessageParser)->parse($pesan, $m2, Carbon::now(), false);

        $this->assertSame(55.5, $r['flow_rate']);
        $this->assertSame(1200, $r['pos_int']);
        $this->assertSame(90, $r['signal_quality']);
        $this->assertNull($r['velocity']); // tidak dipetakan: tidak jatuh ke titik bawaan meter 1
    }

    public function test_mode_ketat_tanpa_titik_meter_ini_diabaikan(): void
    {
        $parser = new MessageParser;
        $r = $parser->parse($this->pesan(['REG21000' => '142.6']), ['flow_rate' => 'REG21020'], Carbon::now(), false);

        $this->assertNull($r);
    }

    public function test_titik_gagal_hanya_dihitung_untuk_meter_pemiliknya(): void
    {
        $pesan = json_encode(['sensorDatas' => [
            ['value' => '142.6', 'flag' => 'REG21000', 'status' => '1'],
            ['value' => '0', 'flag' => 'REG21020', 'status' => '0'],
        ], 'time' => '1794500845']);

        $p = new MessageParser;
        $this->assertNull($p->parse($pesan, ['flow_rate' => 'REG21020'], Carbon::now(), false));
        $this->assertSame('Pembacaan gagal: meter tidak merespons', $p->ignoreReason);

        $r = $p->parse($pesan, ['flow_rate' => 'REG21000'], Carbon::now(), false);
        $this->assertSame(142.6, $r['flow_rate']);
    }
}
