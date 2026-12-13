<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'reflection_id',
    'event_type',
    'category',
    'model',
    'input_chars',
    'prompt_tokens',
    'output_tokens',
    'total_tokens',
    'latency_ms',
    'status',
    'error_message',
    'ip_address',
    'user_agent',
    'metadata',
])]
class UsageLog extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_chars' => 'integer',
            'prompt_tokens' => 'integer',
            'output_tokens' => 'integer',
            'total_tokens' => 'integer',
            'latency_ms' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reflection(): BelongsTo
    {
        return $this->belongsTo(Reflection::class);
    }
}
