<?php

namespace App\Modules\Planning\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Track extends Model
{
    protected $table = 'planning_tracks';

    protected $guarded = ['id'];

    protected $casts = [
        'slot' => 'integer',
        'archived_at' => 'immutable_datetime',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Cycle, $this> */
    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    /** @return HasMany<Goal, $this> */
    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /** @return HasMany<TrackPriority, $this> */
    public function priorities(): HasMany
    {
        return $this->hasMany(TrackPriority::class);
    }

    public function isActive(): bool
    {
        return $this->slot !== null;
    }

    public function priorityGoalIdOn(CarbonImmutable $date): ?int
    {
        return $this->priorities
            ->filter(fn (TrackPriority $priority): bool => $priority->effective_from <= $date)
            ->sortByDesc('effective_from')
            ->first()?->goal_id;
    }
}
