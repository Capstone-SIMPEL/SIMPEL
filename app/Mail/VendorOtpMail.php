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

    public function __construct(
        public string $otpCode,
        public string $companyName,
        public string $picName,
        public int $expiresMinutes = 1,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode Verifikasi Pendaftaran Vendor — '.config('app.name', 'SIMPEL'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.vendor-otp',
        );
    }
}
