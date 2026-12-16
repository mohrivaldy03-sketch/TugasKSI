<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Verifikasi OTP - {{ $appName }}</title>
</head>
<body style="margin:0; padding:24px; background-color:#f1f5f9; font-family:'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px; margin:0 auto; background-color:#ffffff; border:1px solid #e2e8f0; border-radius:16px; overflow:hidden;">
        <tr>
            <td style="background:linear-gradient(135deg, #0f172a 0%, #1d4ed8 100%); padding:24px 28px; color:#ffffff;">
                <div style="font-size:12px; letter-spacing:0.08em; text-transform:uppercase; color:#93c5fd; font-weight:700;">
                    Verifikasi Keamanan Akun
                </div>
                <div style="font-size:20px; font-weight:800; margin-top:4px;">
                    {{ $appName }}
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                    Halo <strong>{{ $recipientName }}</strong>,
                </p>
                <p style="margin:0 0 20px 0; font-size:14px; line-height:1.6; color:#334155;">
                    Berikut adalah kode verifikasi satu kali (OTP) untuk melanjutkan proses <strong>{{ $purposeLabel }}</strong>:
                </p>

                <div style="background-color:#eff6ff; border:2px dashed #2563eb; border-radius:12px; padding:20px; text-align:center; margin:0 0 20px 0;">
                    <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.12em; color:#1d4ed8; font-weight:700; margin-bottom:8px;">
                        Kode OTP 6 Digit
                    </div>
                    <div style="font-family:Consolas, 'Courier New', monospace; font-size:34px; font-weight:800; letter-spacing:10px; color:#0f172a;">
                        {{ $otpCode }}
                    </div>
                </div>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 16px; margin-bottom:20px; font-size:12px; color:#475569;">
                    <tr>
                        <td style="padding:3px 0;"><strong>Masa Berlaku:</strong> {{ $ttlMinutes }} menit sejak dikirim</td>
                    </tr>
                    <tr>
                        <td style="padding:3px 0;"><strong>Waktu Permintaan:</strong> {{ $requestedAt }}</td>
                    </tr>
                    <tr>
                        <td style="padding:3px 0;"><strong>Sifat Kode:</strong> Hanya berlaku 1 kali penggunaan</td>
                    </tr>
                </table>

                <div style="background-color:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:12px 14px; font-size:12px; line-height:1.6; color:#92400e;">
                    <strong>Peringatan Keamanan:</strong> Jangan pernah membagikan kode OTP ini kepada siapa pun, termasuk pihak yang mengaku sebagai petugas atau administrator. Jika Anda tidak melakukan permintaan ini, abaikan email ini dan segera ubah kata sandi Anda.
                </div>
            </td>
        </tr>
        <tr>
            <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:16px 28px; font-size:11px; color:#64748b; text-align:center;">
                Email ini dikirim secara otomatis oleh sistem keamanan {{ $appName }}. Mohon tidak membalas email ini.
            </td>
        </tr>
    </table>
</body>
</html>
