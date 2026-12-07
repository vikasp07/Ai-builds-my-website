<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    use HasFactory;

    public const TYPE_DISAMBIGUATION = 'disambiguation';
    public const TYPE_CONFLICT = 'conflict';
    public const TYPE_MISSING = 'missing';
    public const TYPE_BLOCKED_SOURCE = 'blocked_source';

    public const STATUS_OPEN = 'open';
    public const STATUS_ANSWERED = 'answered';

    protected $fillable = [
        'business_id',
        'type',
        'payload',
        'status',
        'answer',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'answer' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
