<?php

namespace App\Modules\Planning\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property list<string> $fields
 * @property list<array<string, mixed>> $kpi_templates
 */
class GoalType extends Model
{
    protected $table = 'planning_goal_types';

    protected $guarded = ['id'];

    protected $casts = [
        'fields' => 'array',
        'kpi_templates' => 'array',
        'version' => 'integer',
        'is_active' => 'boolean',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
