<?php

namespace App\Modules\Planning\Models;

use App\Modules\Planning\Enums\ScheduleKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property list<int> $weekdays
 */
class GoalVersion extends Model
{
    protected $table = 'planning_goal_versions';

    protected $guarded = ['id'];

    protected $casts = [
        'effective_from' => 'immutable_date',
        'schedule' => ScheduleKind::class,
        'weekdays' => 'array',
        'times_per_week' => 'integer',
        'is_paused' => 'boolean',
    ];

    /** @return BelongsTo<Goal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }
}
