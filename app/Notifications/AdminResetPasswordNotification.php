<?php

namespace App\Notifications;

use App\Mail\AdminPasswordResetMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;

class AdminResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): Mailable
    {
        
        $url = route('admin.password.reset.form', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);

        return (new AdminPasswordResetMail(
            resetUrl: $url,
            recipientName: $notifiable->name ?: 'Administrator'
        ))->to($notifiable->email);
    }
}
