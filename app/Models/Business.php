<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Business extends Model
{
    use HasFactory;

    public const STATUS_INTAKE = 'intake';
    public const STATUS_DISAMBIGUATION = 'disambiguation';
    public const STATUS_INGESTING = 'ingesting';
    public const STATUS_REVIEW = 'review';
    public const STATUS_GENERATING = 'generating';
    public const STATUS_READY = 'ready';

    protected $fillable = [
        'user_id',
        'name',
        'city',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(Source::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function site(): HasOne
    {
        return $this->hasOne(Site::class);
    }

    public function hasBlockingQuestions(): bool
    {
        return $this->questions()
            ->where('status', Question::STATUS_OPEN)
            ->whereIn('type', [Question::TYPE_DISAMBIGUATION, Question::TYPE_CONFLICT])
            ->exists();
    }
}
