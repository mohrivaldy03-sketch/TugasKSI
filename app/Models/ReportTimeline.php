<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportTimeline extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_id',
        'officer_id',
        'status',
        'notes',
        'proof_image',
    ];

    protected $casts = [
        'notes' => 'encrypted',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_id');
    }

    public function getStatusMeta(): array
    {
        return match ($this->status) {
            'pending' => [
                'label' => 'Menunggu Verifikasi',
                'class' => 'bg-amber-50 text-amber-800 border-amber-200',
                'dot'   => 'bg-amber-500',
            ],
            'in_progress' => [
                'label' => 'Sedang Ditindaklanjuti',
                'class' => 'bg-blue-50 text-blue-800 border-blue-200',
                'dot'   => 'bg-blue-600',
            ],
            'resolved' => [
                'label' => 'Selesai Ditangani',
                'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'dot'   => 'bg-emerald-600',
            ],
            'rejected' => [
                'label' => 'Laporan Ditolak',
                'class' => 'bg-rose-50 text-rose-800 border-rose-200',
                'dot'   => 'bg-rose-600',
            ],
            default => [
                'label' => 'Pembaruan',
                'class' => 'bg-slate-100 text-slate-700 border-slate-200',
                'dot'   => 'bg-slate-400',
            ],
        };
    }
}
