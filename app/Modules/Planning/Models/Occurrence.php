<?php

namespace App\Modules\Planning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Occurrence extends Model
{
    protected $table = 'planning_occurrences';

    protected $guarded = ['id'];

    protected $casts = [
        'occurs_on' => 'immutable_date',
        'completed_at' => 'immutable_datetime',
    ];

    /** @return BelongsTo<Goal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }
}
