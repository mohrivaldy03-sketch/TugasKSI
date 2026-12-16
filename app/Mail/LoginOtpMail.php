<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LoginOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $otpCode,
        public readonly string $recipientName,
        public readonly string $purposeLabel,
        public readonly int $ttlMinutes = 5,
        public readonly string $requestedAt = '',
    ) {
    }

    public function envelope(): Envelope
    {
        $appName = config('app.name', 'Lapor Lingkungan');

        return new Envelope(
            subject: "[{$appName}] Kode Verifikasi OTP ({$this->purposeLabel})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.login_otp',
            text: 'emails.login_otp_text',
            with: [
                'appName'       => config('app.name', 'Lapor Lingkungan'),
                'otpCode'       => $this->otpCode,
                'recipientName' => $this->recipientName,
                'purposeLabel'  => $this->purposeLabel,
                'ttlMinutes'    => $this->ttlMinutes,
                'requestedAt'   => $this->requestedAt ?: now()->format('d M Y, H:i:s'),
            ],
        );
    }
}
