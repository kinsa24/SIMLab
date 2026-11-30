<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $kode,
        public readonly int $masaBerlakuMenit,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode Verifikasi Lupa Password SIM Lab',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-otp',
            with: [
                'kode' => $this->kode,
                'masaBerlakuMenit' => $this->masaBerlakuMenit,
            ],
        );
    }
}
