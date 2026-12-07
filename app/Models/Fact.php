<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fact extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CONFLICT = 'conflict';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_USER_PROVIDED = 'user_provided';

    protected $fillable = [
        'business_id',
        'key',
        'value',
        'source_id',
        'snippet',
        'confidence',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
            'confidence' => 'float',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function isUsableForGeneration(): bool
    {
        return in_array($this->status, [self::STATUS_CONFIRMED, self::STATUS_USER_PROVIDED], true);
    }
}
