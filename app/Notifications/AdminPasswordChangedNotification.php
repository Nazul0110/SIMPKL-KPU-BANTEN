<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminPasswordChangedNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pemberitahuan Keamanan: Password Admin SIMPKL Diganti')
            ->greeting('Halo, '.$notifiable->name)
            ->line('Password akun admin SIMPKL Anda baru saja diganti.')
            ->line('Waktu: '.now()->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB.')
            ->line('Jika bukan Anda yang melakukannya, segera hubungi pengelola sistem.');
    }
}
