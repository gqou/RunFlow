<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Salinan email dari notifikasi di dalam aplikasi. Dikirim lewat queue supaya
 * aksi pengguna (setuju, tolak, kirim pesan) tidak menunggu server email.
 */
class EventUpdateNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private const SUBJECTS = [
        'event_submitted'  => 'Pengajuan event baru: :event',
        'event_approved'   => 'Event disetujui: :event',
        'event_rejected'   => 'Pengajuan ditolak: :event',
        'event_unrejected' => 'Penolakan dibatalkan: :event',
        'event_completed'  => 'Event selesai: :event',
        'new_message'      => 'Pesan baru di :event',
    ];

    public function __construct(
        public string $type,
        public int $eventId,
        public string $eventName,
        public string $pesan,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $subject = str_replace(':event', $this->eventName, self::SUBJECTS[$this->type] ?? 'Kabar terbaru: :event');

        $url = $notifiable->isEO()
            ? route('eo.events.show', $this->eventId)
            : route('client.events.show', $this->type === 'new_message'
                ? ['event' => $this->eventId, 'open' => 'chat']
                : $this->eventId);

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line($this->pesan)
            ->action($this->type === 'new_message' ? 'Buka diskusi' : 'Lihat event', $url)
            ->salutation('Salam, RunFlow');
    }
}
