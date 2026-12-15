<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditUnmaskLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_id',
        'admin_id',
        'reason',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'reason' => 'encrypted',
        'ip_address' => 'encrypted',
        'user_agent' => 'encrypted',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
