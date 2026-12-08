<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    use HasFactory;

    public const TYPE_USER_INPUT = 'user_input';
    public const TYPE_WEB_LINK = 'web_link';
    public const TYPE_SOCIAL_LINK = 'social_link';
    public const TYPE_GOOGLE_LISTING = 'google_listing';
    public const TYPE_FILE = 'file';
    public const TYPE_WEB_SEARCH = 'web_search';

    public const STATUS_PENDING = 'pending';
    public const STATUS_OK = 'ok';
    public const STATUS_BLOCKED = 'blocked';
    public const STATUS_FAILED = 'failed';
    public const STATUS_PARTIAL = 'partial';

    protected $fillable = [
        'business_id',
        'type',
        'url',
        'path',
        'fetch_status',
        'raw_text',
        'meta',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'fetched_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }
}
