<?php

namespace Tests\Feature;

use App\Models\ClientProfile;
use App\Models\Event;
use App\Models\EventKategoriLomba;
use App\Models\EventProgress;
use App\Models\PesertaEvent;
use App\Models\User;
use App\Support\RacePace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RaceDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $eo;
    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->eo = User::factory()->eo()->create();
        $this->client = User::factory()->client()->create();
        ClientProfile::create(['user_id' => $this->client->id, 'nama_pic' => $this->client->name]);
    }

    private function event(array $attr = []): Event
    {
        return Event::create($attr + [
            'id_client' => $this->client->id,
            'nama_event' => 'Uji Race Run',
            'kategori_event' => 'Road Run',
            'target_peserta' => 100,
            'tanggal_event' => now()->addDays(70)->toDateString(),
            'status_event' => 'In Progress',
        ]);
    }

    private function peserta(Event $event, EventKategoriLomba $kat, int $jumlah, Carbon $waktu): void
    {
        foreach (range(1, $jumlah) as $i) {
            PesertaEvent::create([
                'id_event' => $event->id, 'id_kategori_lomba' => $kat->id, 'id_pendaftaran' => uniqid('P'),
                'nama_peserta' => "Pelari $i", 'gender' => 'L', 'usia' => 30, 'kategori' => $kat->nama_kategori,
                'waktu_daftar' => $waktu,
            ]);
        }
    }

    public function test_distance_is_guessed_from_category_name(): void
    {
        $this->assertSame(5.0, EventKategoriLomba::tebakJarak('5K'));
        $this->assertSame(21.1, EventKategoriLomba::tebakJarak('21K'));
        $this->assertSame(21.1, EventKategoriLomba::tebakJarak('Half Marathon'));
        $this->assertSame(42.2, EventKategoriLomba::tebakJarak('Full Marathon'));
        $this->assertSame(7.5, EventKategoriLomba::tebakJarak('7,5 km'));
        $this->assertNull(EventKategoriLomba::tebakJarak('Fun Run'));
    }

    public function test_client_submits_event_with_location_race_pack_and_category_details(): void
    {
        $race = now()->addMonths(2)->toDateString();
        $this->actingAs($this->client)->post(route('client.events.store'), [
            'nama_event' => 'Monas Night Run',
            'kategori_event' => 'Road Run',
            'target_peserta' => 300,
            'tanggal_event' => $race,
            'lokasi' => 'Monas, Jakarta Pusat',
            'link_rute' => 'https://strava.com/routes/123',
            'lokasi_rpc' => 'Senayan City',
            'rpc_mulai' => now()->addMonths(2)->subDays(2)->toDateString(),
            'kategori_lomba' => [
                ['nama' => '5K', 'kuota' => 200, 'jarak' => '', 'jam_start' => '06:00', 'cut_off' => '60'],
                ['nama' => 'Half Marathon', 'kuota' => 100, 'jarak' => '', 'jam_start' => '04:30', 'cut_off' => '210'],
            ],
        ])->assertRedirect(route('client.dashboard'));

        $event = Event::where('nama_event', 'Monas Night Run')->firstOrFail();
        $this->assertSame('Monas, Jakarta Pusat', $event->lokasi);
        $this->assertTrue($event->rpc_selesai->isSameDay($event->rpc_mulai), 'RPC satu hari kalau tanggal selesai kosong');
        $kat = $event->kategoriLomba->keyBy('nama_kategori');
        $this->assertSame(5.0, $kat['5K']->jarak_km);
        $this->assertSame(21.1, $kat['Half Marathon']->jarak_km);
        $this->assertSame('3 jam 30 menit', $kat['Half Marathon']->cutOffLabel());
        $this->assertSame('04:30', $event->flagOffAt()->format('H:i'));
    }

    public function test_race_pack_after_race_day_is_rejected(): void
    {
        $this->actingAs($this->client)->post(route('client.events.store'), [
            'nama_event' => 'Salah RPC', 'kategori_event' => 'Road Run', 'target_peserta' => 10,
            'tanggal_event' => now()->addDays(10)->toDateString(),
            'rpc_mulai' => now()->addDays(12)->toDateString(),
            'kategori_lomba' => [['nama' => '5K', 'kuota' => 10]],
        ])->assertSessionHasErrors('rpc_mulai');
    }

    public function test_eo_updates_race_details_and_client_sees_them(): void
    {
        $event = $this->event();
        $kat = EventKategoriLomba::create(['id_event' => $event->id, 'nama_kategori' => '10K', 'kuota' => 100, 'urutan' => 0]);

        $this->actingAs($this->eo)->patch(route('eo.events.race-detail', $event), [
            'lokasi' => 'GBK Senayan',
            'link_rute' => 'https://maps.app.goo.gl/abc',
            'kategori' => [$kat->id => ['jarak' => '10', 'jam_start' => '05:30', 'cut_off' => '100']],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(10.0, $kat->fresh()->jarak_km);
        $this->actingAs($this->client)->get(route('client.events.show', $event))
            ->assertOk()
            ->assertSee('GBK Senayan')
            ->assertSee('Lihat peta rute')
            ->assertSee('Start 05.30, cut-off 1 jam 40 menit')
            ->assertSee($event->nomorBib());
    }

    public function test_client_cannot_update_race_details(): void
    {
        $event = $this->event();
        $this->actingAs($this->client)->patch(route('eo.events.race-detail', $event), ['lokasi' => 'X'])->assertForbidden();
    }

    public function test_pace_projects_when_target_is_reached(): void
    {
        $sekarang = now();
        $event = $this->event(['target_peserta' => 100, 'tanggal_event' => $sekarang->copy()->addDays(70)->toDateString()]);
        $kat = EventKategoriLomba::create(['id_event' => $event->id, 'nama_kategori' => '5K', 'kuota' => 100, 'urutan' => 0]);
        $this->peserta($event, $kat, 28, $sekarang->copy()->subDays(14)); // 28 orang sejak 14 hari lalu = 14/minggu

        $pace = RacePace::hitung($event->load('peserta'), $sekarang);

        $this->assertSame('aman', $pace['status']);
        $this->assertEqualsWithDelta(14.0, $pace['per_minggu'], 0.1);
        $this->assertSame(168, $pace['proyeksi']);
        $this->assertSame(36, (int) $pace['tercapai_pada']->diffInDays($sekarang->copy()->startOfDay(), true));
    }

    public function test_pace_reports_shortfall_when_behind(): void
    {
        $sekarang = now();
        $event = $this->event(['target_peserta' => 500, 'tanggal_event' => $sekarang->copy()->addDays(28)->toDateString()]);
        $kat = EventKategoriLomba::create(['id_event' => $event->id, 'nama_kategori' => '5K', 'kuota' => 500, 'urutan' => 0]);
        $this->peserta($event, $kat, 28, $sekarang->copy()->subDays(10));

        $pace = RacePace::hitung($event->load('peserta'), $sekarang);

        $this->assertSame('tertinggal', $pace['status']);
        $this->assertSame(106, $pace['proyeksi']); // 2,8/hari x 28 hari + 28
        $this->assertSame(394, $pace['selisih']);
        $this->actingAs($this->client)->get(route('client.events.show', $event))->assertSee('kurang 394');
    }

    public function test_completed_event_shows_finisher_sheet_and_route(): void
    {
        $event = $this->event(['status_event' => 'Completed', 'tanggal_event' => now()->subDays(3)->toDateString()]);
        $kat = EventKategoriLomba::create(['id_event' => $event->id, 'nama_kategori' => '10K', 'jarak_km' => 10, 'kuota' => 50, 'urutan' => 0]);
        $this->peserta($event, $kat, 3, now()->subDays(20));
        EventProgress::create(['id_event' => $event->id, 'nama_tahapan' => 'Persiapan', 'status_tahapan' => 'Done', 'urutan' => 0]);

        $this->actingAs($this->client)->get(route('client.events.show', $event))
            ->assertOk()
            ->assertSee('sudah finish')
            ->assertSee('30 km')
            ->assertSee('Semua checkpoint selesai');
    }
}
