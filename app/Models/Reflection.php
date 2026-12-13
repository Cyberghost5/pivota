<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'category',
    'original_text',
    'feeling',
    'what_matters_beneath',
    'action_statement',
    'one_next_step',
    'insight',
    'is_completed',
    'completed_at',
])]
class Reflection extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'Work',
        'Family',
        'Relationships',
        'Money',
        'Health',
        'Society',
        'Personal',
        'Other',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function usageLogs(): HasMany
    {
        return $this->hasMany(UsageLog::class);
    }
}
