<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'color_code',
    ];

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function getBadgeClass(): string
    {
        return match ($this->color_code) {
            'amber'   => 'bg-amber-50 text-amber-800 border-amber-200/80',
            'blue'    => 'bg-sky-50 text-sky-800 border-sky-200/80',
            'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200/80',
            'purple'  => 'bg-purple-50 text-purple-800 border-purple-200/80',
            'rose'    => 'bg-rose-50 text-rose-800 border-rose-200/80',
            'teal'    => 'bg-teal-50 text-teal-800 border-teal-200/80',
            default   => 'bg-blue-50 text-blue-800 border-blue-200/80',
        };
    }
}
