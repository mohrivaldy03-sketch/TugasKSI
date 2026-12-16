<?php

namespace Tests\Concerns;

use App\Mail\LoginOtpMail;
use Illuminate\Support\Facades\Mail;

trait InteractsWithEmailOtp
{
    /**
     * Ambil kode OTP terakhir yang dikirim ke alamat email tertentu saat Mail::fake() aktif.
     */
    protected function lastOtpCodeFor(string $email): string
    {
        $sent = Mail::sent(LoginOtpMail::class, function (LoginOtpMail $mail) use ($email) {
            return $mail->hasTo($email);
        });

        $this->assertNotEmpty($sent, "Tidak ada LoginOtpMail yang dikirim ke {$email}.");

        /** @var LoginOtpMail $latest */
        $latest = $sent->last();

        return $latest->otpCode;
    }

    /**
     * Selesaikan tantangan OTP yang baru saja diterbitkan untuk email tertentu.
     */
    protected function completeEmailOtp(string $email)
    {
        $code = $this->lastOtpCodeFor($email);

        return $this->post(route('auth.otp.verify'), [
            'code' => $code,
        ]);
    }
}
