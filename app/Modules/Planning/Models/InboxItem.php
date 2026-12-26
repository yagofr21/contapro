<?php

namespace App\Modules\Planning\Models;

use App\Models\User;
use App\Modules\Planning\Enums\InboxStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InboxItem extends Model
{
    protected $table = 'planning_inbox_items';

    protected $guarded = ['id'];

    protected $casts = [
        'status' => InboxStatus::class,
        'deferred_until' => 'immutable_date',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Goal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }
}
