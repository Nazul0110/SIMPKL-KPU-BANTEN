<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminPasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $resetUrl,
        public readonly string $recipientName
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pemulihan Kata Sandi Administrator | SIMPKL KPU Banten'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-reset-password',
            with: [
                'resetUrl' => $this->resetUrl,
                'recipientName' => $this->recipientName,
            ]
        );
    }
}
