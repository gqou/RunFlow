<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $menit = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

        return (new MailMessage)
            ->subject('Atur ulang password RunFlow')
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Kami menerima permintaan untuk mengatur ulang password akun RunFlow Anda.')
            ->action('Atur ulang password', $url)
            ->line("Tautan ini berlaku {$menit} menit.")
            ->line('Kalau Anda tidak meminta ini, abaikan email ini. Password Anda tidak berubah.')
            ->salutation('Salam, RunFlow');
    }
}
