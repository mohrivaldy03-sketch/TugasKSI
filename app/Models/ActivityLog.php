<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const EVENT_LABELS = [
        'login_success'          => 'Login Berhasil',
        'login_failed'           => 'Login Gagal',
        'login_locked_out'       => 'Login Dikunci',
        'logout'                 => 'Logout',
        'session_replaced'       => 'Sesi Digantikan',
        'idle_timeout'           => 'Idle Timeout',
        '2fa_challenge_issued'   => 'Tantangan 2FA',
        '2fa_setup_started'      => 'Setup 2FA Dimulai',
        '2fa_enabled'            => '2FA Diaktifkan',
        '2fa_failed'             => 'Verifikasi 2FA Gagal',
        '2fa_recovery_used'      => 'Kode Pemulihan 2FA',
        'otp_sent'               => 'OTP Email Dikirim',
        'otp_resent'             => 'OTP Email Dikirim Ulang',
        'otp_verified'           => 'OTP Email Terverifikasi',
        'otp_failed'             => 'Verifikasi OTP Gagal',
        'otp_locked_out'         => 'Verifikasi OTP Dikunci',
        'otp_send_failed'        => 'Pengiriman OTP Gagal',
        'terms_accepted'         => 'S&K Disetujui',
        'identity_unmasked'      => 'Identitas Dibuka',
    ];

    protected $fillable = [
        'user_id',
        'actor_name',
        'actor_email',
        'actor_email_hash',
        'actor_role',
        'event',
        'category',
        'severity',
        'description',
        'ip_address',
        'ip_hash',
        'user_agent',
        'route',
        'method',
        'metadata',
    ];

    protected $casts = [
        'actor_email' => 'encrypted',
        'ip_address'  => 'encrypted',
        'user_agent'  => 'encrypted',
        'metadata'    => 'encrypted:array',
        'created_at'  => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getEventLabelAttribute(): string
    {
        return self::EVENT_LABELS[$this->event] ?? Str::headline($this->event);
    }

    public function getSeverityLabelAttribute(): string
    {
        return match ($this->severity) {
            'critical' => 'Kritis',
            'warning'  => 'Peringatan',
            default    => 'Informasi',
        };
    }

    public function getSeverityClassAttribute(): string
    {
        return match ($this->severity) {
            'critical' => 'bg-rose-100 text-rose-800 border-rose-200',
            'warning'  => 'bg-amber-100 text-amber-800 border-amber-200',
            default    => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }
}
