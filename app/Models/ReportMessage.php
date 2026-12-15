<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_id',
        'user_id',
        'message',
    ];

    protected $casts = [
        'message' => 'encrypted',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getSenderDisplayName(?User $viewer = null): string
    {
        $isAuthor = $this->user_id === $this->report->user_id;

        if ($isAuthor) {
            if ($viewer && $viewer->id === $this->user_id) {
                return $this->report->is_anonymous
                    ? 'Anda (Pelapor - Mode Anonim Aktif)'
                    : 'Anda (Pelapor)';
            }

            return $this->report->is_anonymous
                ? 'Warga Pelapor (Identitas Terproteksi)'
                : ($this->user->name . ' (Pelapor)');
        }

        if ($this->user->isAdmin()) {
            return 'Administrator Sistem (' . $this->user->name . ')';
        }

        if ($this->user->isOfficer()) {
            return 'Petugas Lapangan (' . $this->user->name . ')';
        }

        return $this->user->name;
    }
}
