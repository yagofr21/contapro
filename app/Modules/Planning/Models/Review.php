<?php

namespace App\Modules\Planning\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, string> $answers
 * @property array<int|string, array<string, mixed>> $decisions
 * @property list<array<string, mixed>>|null $snapshot
 */
class Review extends Model
{
    protected $table = 'planning_reviews';

    protected $guarded = ['id'];

    protected $casts = [
        'week_start' => 'immutable_date',
        'answers' => 'array',
        'decisions' => 'array',
        'snapshot' => 'array',
        'closed_at' => 'immutable_datetime',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }
}
