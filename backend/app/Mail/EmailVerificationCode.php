<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email berisi kode OTP 6 digit. Kode ada di subjek agar terbaca dari notifikasi HP.
 * Sengaja tanpa tautan: pengguna mengetik kodenya di halaman Verifikasi Email.
 */
class EmailVerificationCode extends Mailable
{
    use Queueable;

    public function __construct(
        public User $user,
        public string $code,
        public int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} adalah kode verifikasi Omah Wacan");
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.verification-code',
            text: 'mail.verification-code-text',
        );
    }
}
