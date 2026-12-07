<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'type',
        'content',
        'fact_ids',
        'position',
        'locked',
        'visible',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'fact_ids' => 'array',
            'locked' => 'boolean',
            'visible' => 'boolean',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
