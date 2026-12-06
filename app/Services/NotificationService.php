<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Event;
use App\Models\Message;
use App\Models\User;
use App\Notifications\EventUpdateNotification;
use Illuminate\Support\Str;

class NotificationService
{
    public static function notifyEOStaff(string $type, Event $event, string $pesan): void
    {
        $eoUsers = User::where('role', 'EO')->where('status_akun', 'Aktif')->get();

        foreach ($eoUsers as $eo) {
            AppNotification::create([
                'user_id'  => $eo->id,
                'type'     => $type,
                'id_event' => $event->id,
                'pesan'    => $pesan,
            ]);

            self::email($eo, $type, $event, $pesan);
        }
    }

    public static function notifyClient(string $type, Event $event, string $pesan): void
    {
        if (! $event->id_client) {
            return;
        }

        AppNotification::create([
            'user_id'  => $event->id_client,
            'type'     => $type,
            'id_event' => $event->id,
            'pesan'    => $pesan,
        ]);

        if ($client = $event->client) {
            self::email($client, $type, $event, $pesan);
        }
    }

    /**
     * Email untuk pesan chat baru. Hanya dikirim untuk pesan pertama yang belum dibaca
     * penerima di event tersebut, supaya obrolan cepat tidak membanjiri inbox.
     */
    public static function notifyNewMessage(Message $message, Event $event, User $sender): void
    {
        // Pesan lain dari pihak pengirim (Client, atau tim EO) yang belum dibaca pihak penerima.
        $belumDibacaSebelumnya = Message::where('id_event', $event->id)
            ->where('id', '!=', $message->id)
            ->where('id_pengirim', $sender->isClient() ? '=' : '!=', $event->id_client)
            ->whereNull('read_at')
            ->whereNull('deleted_at')
            ->exists();

        if ($belumDibacaSebelumnya) {
            return;
        }

        $cuplikan = $message->isi_pesan
            ? '"' . Str::limit($message->isi_pesan, 140) . '"'
            : 'Mengirim lampiran ' . ($message->attachment_name ?? 'file') . '.';
        $pesan = "{$sender->name} mengirim pesan di {$event->nama_event}: {$cuplikan}";

        $penerima = $sender->isClient()
            ? User::where('role', 'EO')->where('status_akun', 'Aktif')->get()
            : collect([$event->client])->filter();

        foreach ($penerima as $user) {
            self::email($user, 'new_message', $event, $pesan);
        }
    }

    public static function unreadCountFor(User $user): int
    {
        return AppNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    private static function email(User $user, string $type, Event $event, string $pesan): void
    {
        if (! $user->email || ! $user->isAktif()) {
            return;
        }

        $user->notify(new EventUpdateNotification($type, $event->id, $event->nama_event, $pesan));
    }
}
