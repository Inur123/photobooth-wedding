<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Config;
use Override;

class QueuedResetPassword extends BaseResetPassword implements ShouldQueue
{
    use Queueable;

    /** @param string $url */
    #[Override]
    protected function buildMailMessage($url): MailMessage
    {
        $broker = Config::string('auth.defaults.passwords');

        return (new MailMessage)
            ->subject('Buat kata sandi baru untuk titip.moment')
            ->greeting('Buat kata sandi baru')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun titip.moment milikmu.')
            ->action('Atur Ulang Kata Sandi', $url)
            ->line('Kalau kamu tidak meminta perubahan ini, abaikan email ini. Kata sandimu tidak akan berubah.')
            ->view(['html' => 'mail.account', 'text' => 'mail.account-text'], [
                'minutes' => Config::integer("auth.passwords.{$broker}.expire"),
            ]);
    }
}
