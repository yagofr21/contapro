<?php

namespace App\Modules\Planning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StepCheck extends Model
{
    protected $table = 'planning_step_checks';

    protected $guarded = ['id'];

    protected $casts = [
        'checked_on' => 'immutable_date',
    ];

    /** @return BelongsTo<GoalStep, $this> */
    public function step(): BelongsTo
    {
        return $this->belongsTo(GoalStep::class, 'goal_step_id');
    }
}
