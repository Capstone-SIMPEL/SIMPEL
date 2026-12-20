<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VendorOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public const PURPOSE_REGISTRATION = 'registration';

    public const PURPOSE_EMAIL_CHANGE = 'email_change';

    public function __construct(
        public string $otpCode,
        public string $companyName,
        public string $picName,
        public int $expiresMinutes = 1,
        public string $purpose = self::PURPOSE_REGISTRATION,
    ) {}

    public function envelope(): Envelope
    {
        $subjectPrefix = $this->purpose === self::PURPOSE_EMAIL_CHANGE
            ? 'Kode Verifikasi Perubahan Email Akun Vendor'
            : 'Kode Verifikasi Pendaftaran Vendor';

        return new Envelope(
            subject: $subjectPrefix.' — '.config('app.name', 'SIMPEL'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.vendor-otp',
        );
    }
}
