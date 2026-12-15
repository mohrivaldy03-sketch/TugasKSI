<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'user_id',
        'category_id',
        'title',
        'description',
        'address',
        'latitude',
        'longitude',
        'image_url',
        'is_anonymous',
        'status',
        'upvotes_count',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'is_anonymous' => 'boolean',
        'upvotes_count' => 'integer',
        'description' => 'encrypted',
        'address' => 'encrypted',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(ReportTimeline::class)->orderBy('created_at', 'asc');
    }

    public function supports(): HasMany
    {
        return $this->hasMany(ReportSupport::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ReportMessage::class)->orderBy('created_at', 'asc');
    }

    public function unmaskLogs(): HasMany
    {
        return $this->hasMany(AuditUnmaskLog::class)->orderBy('created_at', 'desc');
    }

    public function latestUnmaskLog(): HasOne
    {
        return $this->hasOne(AuditUnmaskLog::class)->latestOfMany();
    }

    public function isUnmasked(): bool
    {
        return $this->unmaskLogs()->exists();
    }

    public function getMaskedName(): string
    {
        $name = $this->user->name ?? 'Anonim';
        $words = explode(' ', trim($name));
        $maskedWords = array_map(function ($word) {
            $len = mb_strlen($word);
            if ($len <= 2) {
                return mb_substr($word, 0, 1) . '*';
            }
            return mb_substr($word, 0, 1) . str_repeat('*', $len - 1);
        }, $words);

        return implode(' ', $maskedWords);
    }

    public function getMaskedEmail(): string
    {
        $email = $this->user->email ?? '';
        if (!str_contains($email, '@')) {
            return '***@***.***';
        }
        [$user, $domain] = explode('@', $email, 2);
        $userLen = mb_strlen($user);
        $maskedUser = $userLen <= 2 ? mb_substr($user, 0, 1) . '*' : mb_substr($user, 0, 1) . str_repeat('*', $userLen - 2) . mb_substr($user, -1);

        $domainParts = explode('.', $domain);
        $maskedDomain = mb_substr($domainParts[0], 0, 1) . str_repeat('*', max(2, mb_strlen($domainParts[0]) - 1)) . (isset($domainParts[1]) ? '.' . $domainParts[1] : '');

        return $maskedUser . '@' . $maskedDomain;
    }

    public function getMaskedPhone(): string
    {
        $phone = preg_replace('/[^0-9]/', '', $this->user->phone ?? '');
        if (mb_strlen($phone) < 8) {
            return '08**-****-****';
        }
        return mb_substr($phone, 0, 4) . '-****-' . mb_substr($phone, -4);
    }

    public function isSupportedBy(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        return $this->supports()->where('user_id', $user->id)->exists();
    }

    public function getStatusMeta(): array
    {
        return match ($this->status) {
            'pending' => [
                'label' => 'Menunggu Verifikasi',
                'class' => 'bg-amber-50 text-amber-800 border-amber-200',
                'dot'   => 'bg-amber-500',
                'badge' => 'text-amber-700 bg-amber-100/60',
            ],
            'in_progress' => [
                'label' => 'Sedang Ditindaklanjuti',
                'class' => 'bg-blue-50 text-blue-800 border-blue-200',
                'dot'   => 'bg-blue-600',
                'badge' => 'text-blue-700 bg-blue-100/60',
            ],
            'resolved' => [
                'label' => 'Selesai Ditangani',
                'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'dot'   => 'bg-emerald-600',
                'badge' => 'text-emerald-700 bg-emerald-100/60',
            ],
            'rejected' => [
                'label' => 'Laporan Ditolak',
                'class' => 'bg-rose-50 text-rose-800 border-rose-200',
                'dot'   => 'bg-rose-600',
                'badge' => 'text-rose-700 bg-rose-100/60',
            ],
            default => [
                'label' => 'Tidak Diketahui',
                'class' => 'bg-slate-100 text-slate-700 border-slate-200',
                'dot'   => 'bg-slate-400',
                'badge' => 'text-slate-700 bg-slate-100',
            ],
        };
    }

    public static function generateTicketNumber(): string
    {
        return 'LP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }
}
