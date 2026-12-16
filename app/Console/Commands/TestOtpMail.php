<?php

namespace App\Console\Commands;

use App\Mail\LoginOtpMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestOtpMail extends Command
{
    protected $signature = 'auth:test-otp-mail {email : Alamat email tujuan uji (mis. nama@gmail.com)}';

    protected $description = 'Menguji pengiriman email OTP ke Gmail/SMTP berdasarkan konfigurasi .env aktif.';

    public function handle(): int
    {
        $email = trim((string) $this->argument('email'));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Alamat email tidak valid: {$email}");

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $host = (string) config('mail.mailers.smtp.host');
        $port = (string) config('mail.mailers.smtp.port');
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $this->info("Mengirim email uji OTP ke {$email} (mailer: {$mailer}, host: {$host}:{$port})...");

        try {
            Mail::to($email)->send(new LoginOtpMail(
                otpCode: $code,
                recipientName: 'Pengujian SMTP Gmail',
                purposeLabel: 'Uji Koneksi Email OTP',
                ttlMinutes: 5,
            ));
        } catch (\Throwable $e) {
            $this->error('Pengiriman email gagal: ' . $e->getMessage());
            $this->line('Pastikan MAIL_MAILER=smtp, MAIL_SCHEME=smtps, MAIL_HOST=smtp.gmail.com, MAIL_PORT=465, dan MAIL_PASSWORD memakai 16-digit Google App Password.');

            return self::FAILURE;
        }

        if ($mailer === 'log') {
            $this->warn("Mailer saat ini masih 'log'. Kode uji ({$code}) tercatat di storage/logs/laravel.log, bukan dikirim ke inbox Gmail.");
        } else {
            $this->info('Email uji OTP berhasil dikirim! Silakan periksa kotak masuk (atau folder Spam) pada Gmail tujuan.');
        }

        return self::SUCCESS;
    }
}
