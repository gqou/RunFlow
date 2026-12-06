<?php

namespace Tests\Feature;

use App\Models\ClientProfile;
use App\Models\Event;
use App\Models\EventKategoriLomba;
use App\Models\PesertaEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PesertaManagementTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = "id_pendaftaran,nama_peserta,gender,usia,kategori,ukuran_jersey,waktu_daftar,nominal_pembayaran\n";

    private User $eo;
    private Event $event;
    private EventKategoriLomba $kat5k;

    protected function setUp(): void
    {
        parent::setUp();

        $this->eo = User::factory()->eo()->create();
        $client = User::factory()->client()->create();
        ClientProfile::create(['user_id' => $client->id, 'nama_pic' => $client->name]);

        $this->event = Event::create([
            'id_client' => $client->id,
            'nama_event' => 'Kelola Peserta Run',
            'kategori_event' => 'Fun Run',
            'target_peserta' => 100,
            'tanggal_event' => now()->addMonth()->toDateString(),
            'status_event' => 'In Progress',
        ]);

        $this->kat5k = EventKategoriLomba::create(['id_event' => $this->event->id, 'nama_kategori' => '5K', 'kuota' => 50, 'urutan' => 0]);
    }

    private function upload(string $rows, array $extra = [])
    {
        return $this->actingAs($this->eo)->post(route('eo.events.upload-csv.store', $this->event), [
            'csv_file' => UploadedFile::fake()->createWithContent('peserta.csv', self::HEADER . $rows),
        ] + $extra);
    }

    private function makePeserta(string $nomor, string $nama = 'Peserta'): PesertaEvent
    {
        return PesertaEvent::create([
            'id_event' => $this->event->id, 'id_kategori_lomba' => $this->kat5k->id, 'id_pendaftaran' => $nomor,
            'nama_peserta' => $nama, 'gender' => 'L', 'usia' => 30, 'kategori' => '5K',
        ]);
    }

    public function test_uploading_same_file_twice_does_not_duplicate_participants(): void
    {
        $rows = "REG-001,Ahmad,L,28,5K,M,,150000\nREG-002,Siti,P,24,5K,S,,120000\n";

        $this->upload($rows)->assertRedirect(route('eo.events.show', $this->event));
        $this->upload($rows)->assertSessionHas('import_errors');

        $this->assertSame(2, PesertaEvent::where('id_event', $this->event->id)->count());
    }

    public function test_duplicate_number_inside_one_file_is_skipped(): void
    {
        $this->upload("REG-001,Ahmad,L,28,5K,M,,0\nREG-001,Budi,L,30,5K,L,,0\n");

        $this->assertSame(['Ahmad'], PesertaEvent::pluck('nama_peserta')->all());
    }

    public function test_replace_mode_swaps_all_participants(): void
    {
        $this->makePeserta('OLD-1', 'Lama Satu');
        $this->makePeserta('OLD-2', 'Lama Dua');

        $this->upload("NEW-1,Baru,P,22,5K,S,,0\n", ['mode' => 'ganti'])->assertSessionHas('success');

        $this->assertSame(['Baru'], PesertaEvent::pluck('nama_peserta')->all());
    }

    public function test_replace_mode_keeps_old_data_when_new_file_has_no_valid_rows(): void
    {
        $this->makePeserta('OLD-1', 'Lama Satu');

        $this->upload("NEW-1,Baru,X,22,5K,S,,0\n", ['mode' => 'ganti'])->assertSessionHas('error');

        $this->assertSame(['Lama Satu'], PesertaEvent::pluck('nama_peserta')->all());
    }

    public function test_eo_can_add_edit_and_delete_a_participant(): void
    {
        $this->actingAs($this->eo)->post(route('eo.events.peserta.store', $this->event), [
            'id_pendaftaran' => 'M-01', 'nama_peserta' => 'Manual', 'gender' => 'P', 'usia' => 27,
            'id_kategori_lomba' => $this->kat5k->id, 'ukuran_jersey' => 'S', 'nominal_pembayaran' => 100000,
        ])->assertRedirect(route('eo.events.peserta', $this->event));

        $peserta = PesertaEvent::firstOrFail();
        $this->assertSame('5K', $peserta->kategori);

        $this->actingAs($this->eo)->patch(route('eo.peserta.update', $peserta), [
            'id_pendaftaran' => 'M-01', 'nama_peserta' => 'Manual Diubah', 'gender' => 'P', 'usia' => 28,
            'id_kategori_lomba' => $this->kat5k->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Manual Diubah', $peserta->fresh()->nama_peserta);

        $this->actingAs($this->eo)->delete(route('eo.peserta.destroy', $peserta))->assertRedirect();
        $this->assertSame(0, PesertaEvent::count());
    }

    public function test_manual_add_rejects_duplicate_number_and_full_quota(): void
    {
        $this->makePeserta('DUP-1');
        $this->kat5k->update(['kuota' => 1]);

        $this->actingAs($this->eo)->post(route('eo.events.peserta.store', $this->event), [
            'id_pendaftaran' => 'DUP-1', 'nama_peserta' => 'X', 'gender' => 'L', 'usia' => 20,
            'id_kategori_lomba' => $this->kat5k->id,
        ])->assertSessionHasErrors(['id_pendaftaran']);

        $this->actingAs($this->eo)->post(route('eo.events.peserta.store', $this->event), [
            'id_pendaftaran' => 'NEW-9', 'nama_peserta' => 'Y', 'gender' => 'L', 'usia' => 20,
            'id_kategori_lomba' => $this->kat5k->id,
        ])->assertSessionHasErrors(['id_kategori_lomba']);

        $this->assertSame(1, PesertaEvent::count());
    }

    public function test_search_and_export(): void
    {
        $this->makePeserta('A-1', 'Agus Setiawan');
        $this->makePeserta('B-2', 'Budi Hartono');

        $this->actingAs($this->eo)->get(route('eo.events.peserta', ['event' => $this->event, 'q' => 'agus']))
            ->assertOk()->assertSee('Agus Setiawan')->assertDontSee('Budi Hartono');

        $csv = $this->actingAs($this->eo)->get(route('eo.events.peserta.export', $this->event))->streamedContent();
        $this->assertStringContainsString('id_pendaftaran,nama_peserta', $csv);
        $this->assertStringContainsString('Agus Setiawan', $csv);
        $this->assertStringContainsString('Budi Hartono', $csv);
    }

    public function test_client_cannot_manage_participants(): void
    {
        $peserta = $this->makePeserta('A-1');

        $this->actingAs($this->event->client)->delete(route('eo.peserta.destroy', $peserta))->assertForbidden();
        $this->assertSame(1, PesertaEvent::count());
    }
}
