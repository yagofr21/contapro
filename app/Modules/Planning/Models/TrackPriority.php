<?php

namespace App\Modules\Planning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackPriority extends Model
{
    protected $table = 'planning_track_priorities';

    protected $guarded = ['id'];

    protected $casts = [
        'effective_from' => 'immutable_date',
    ];

    /** @return BelongsTo<Track, $this> */
    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    /** @return BelongsTo<Goal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }
}
