<?php

namespace Tests\Feature;

use App\Models\AiChat;
use App\Models\AppNotification;
use App\Models\ClientProfile;
use App\Models\Event;
use App\Models\EventKategoriLomba;
use App\Models\User;
use App\Notifications\EventUpdateNotification;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeClient(): User
    {
        $user = User::factory()->client()->create(['password' => 'rahasia123']);
        ClientProfile::create(['user_id' => $user->id, 'nama_pic' => $user->name]);

        return $user;
    }

    private function makeEvent(User $client, string $status = 'Pending'): Event
    {
        $event = Event::create([
            'id_client' => $client->id,
            'nama_event' => 'Notif Run',
            'kategori_event' => 'Fun Run',
            'target_peserta' => 100,
            'tanggal_event' => now()->addMonth()->toDateString(),
            'status_event' => $status,
        ]);
        EventKategoriLomba::create(['id_event' => $event->id, 'nama_kategori' => '5K', 'kuota' => 100, 'urutan' => 0]);

        return $event;
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $client = $this->makeClient();

        $this->post(route('password.email'), ['email' => $client->email])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($client, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $client->email,
            'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('passwordbaru1', $client->fresh()->password));
    }

    public function test_unknown_email_gets_the_same_neutral_message(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'tidak.ada@example.com'])->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    public function test_client_can_update_profile_and_password(): void
    {
        $client = $this->makeClient();

        $this->actingAs($client)->patch(route('profile.update'), [
            'name' => 'Nama Baru', 'email' => $client->email,
            'nama_instansi' => 'Dinas Olahraga', 'nama_pic' => 'Budi', 'no_hp' => '0812 3456', 'alamat' => 'Jl. Lari 1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $client->fresh()->name);
        $this->assertSame('Dinas Olahraga', $client->clientProfile->fresh()->nama_instansi);

        $this->actingAs($client)->put(route('profile.password'), [
            'current_password' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertSessionHasErrorsIn('password', ['current_password']);

        $this->actingAs($client)->put(route('profile.password'), [
            'current_password' => 'rahasia123', 'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('baru12345', $client->fresh()->password));
    }

    public function test_approving_an_event_emails_the_client(): void
    {
        Notification::fake();
        $client = $this->makeClient();
        $event = $this->makeEvent($client);

        $this->actingAs(User::factory()->eo()->create())->post(route('eo.events.approve', $event));

        Notification::assertSentTo($client, EventUpdateNotification::class, fn ($n) => $n->type === 'event_approved');
    }

    public function test_only_first_unread_chat_message_triggers_an_email(): void
    {
        Notification::fake();
        $client = $this->makeClient();
        $eo = User::factory()->eo()->create();
        $event = $this->makeEvent($client, 'In Progress');

        $this->actingAs($client)->postJson(route('client.messages.store', $event), ['isi_pesan' => 'Halo'])->assertSuccessful();
        $this->actingAs($client)->postJson(route('client.messages.store', $event), ['isi_pesan' => 'Ada kabar?'])->assertSuccessful();

        Notification::assertSentToTimes($eo, EventUpdateNotification::class, 1);
    }

    public function test_marking_notification_read_requires_post(): void
    {
        $client = $this->makeClient();
        $event = $this->makeEvent($client);
        $notif = AppNotification::create(['user_id' => $client->id, 'type' => 'x', 'id_event' => $event->id, 'pesan' => 'Tes']);

        $this->actingAs($client)->get('/client/notifications/' . $notif->id . '/read')->assertMethodNotAllowed();
        $this->actingAs($client)->post(route('client.notifications.read', $notif))->assertRedirect(route('client.events.show', $event->id));

        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_ai_daily_limit_is_enforced(): void
    {
        config(['services.llm.daily_limit' => 2]);
        $client = $this->makeClient();
        $event = $this->makeEvent($client, 'In Progress');

        foreach (range(1, 2) as $_) {
            $this->actingAs($client)->postJson(route('client.events.chat', $event), ['pertanyaan' => 'gimana'])->assertOk();
        }

        $this->actingAs($client)->postJson(route('client.events.chat', $event), ['pertanyaan' => 'gimana'])
            ->assertStatus(429)->assertJsonPath('sisa', 0);
        $this->assertSame(2, AiChat::count());
    }

    public function test_eo_cannot_deactivate_another_eo_and_can_view_client_detail(): void
    {
        $eo = User::factory()->eo()->create();
        $otherEo = User::factory()->eo()->create();
        $client = $this->makeClient();
        $this->makeEvent($client);

        $this->actingAs($eo)->patch(route('eo.users.toggle-status', $otherEo))->assertForbidden();
        $this->assertSame('Aktif', $otherEo->fresh()->status_akun);

        $this->actingAs($eo)->get(route('eo.users.show', $client))->assertOk()->assertSee('Notif Run');
        $this->actingAs($eo)->get(route('eo.users.show', $otherEo))->assertNotFound();
    }

    public function test_stage_status_can_be_updated_on_its_own_via_json(): void
    {
        $client = $this->makeClient();
        $event = $this->makeEvent($client, 'In Progress');
        $stage = $event->progress()->create(['nama_tahapan' => 'Venue', 'status_tahapan' => 'Pending', 'urutan' => 0]);

        $this->actingAs(User::factory()->eo()->create())
            ->patchJson(route('eo.progress.update', $stage), ['status_tahapan' => 'Done'])
            ->assertOk()->assertJson(['done' => 1, 'total' => 1]);

        $this->assertSame('Done', $stage->fresh()->status_tahapan);
        $this->assertSame('Venue', $stage->fresh()->nama_tahapan);
    }
}
