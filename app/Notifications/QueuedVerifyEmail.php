<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Config;
use Override;

class QueuedVerifyEmail extends BaseVerifyEmail implements ShouldQueue
{
    use Queueable;

    /** @param string $url */
    #[Override]
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifikasi alamat emailmu di titip.moment')
            ->greeting('Verifikasi alamat emailmu')
            ->line('Konfirmasi alamat email ini agar kamu bisa masuk dan mengelola album acaramu di titip.moment.')
            ->action('Verifikasi Email', $url)
            ->line('Jika kamu tidak mendaftar atau mengganti alamat email di titip.moment, abaikan pesan ini.')
            ->view(['html' => 'mail.account', 'text' => 'mail.account-text'], [
                'minutes' => Config::integer('auth.verification.expire', 60),
            ]);
    }
}
