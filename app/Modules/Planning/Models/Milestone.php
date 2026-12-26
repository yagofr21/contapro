<?php

namespace App\Modules\Planning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Milestone extends Model
{
    protected $table = 'planning_milestones';

    protected $guarded = ['id'];

    protected $casts = [
        'weight' => 'decimal:2',
        'due_on' => 'immutable_date',
        'completed_on' => 'immutable_date',
    ];

    /** @return BelongsTo<Goal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }
}
