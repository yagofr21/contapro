<?php

namespace App\Modules\Planning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoalStep extends Model
{
    protected $table = 'planning_goal_steps';

    protected $guarded = ['id'];

    protected $casts = [
        'position' => 'integer',
    ];

    /** @return BelongsTo<Goal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /** @return HasMany<StepCheck, $this> */
    public function checks(): HasMany
    {
        return $this->hasMany(StepCheck::class);
    }
}
