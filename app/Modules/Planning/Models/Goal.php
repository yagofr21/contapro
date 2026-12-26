<?php

namespace App\Modules\Planning\Models;

use App\Models\User;
use App\Modules\Planning\Enums\GoalStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array{name: string, description: string, fields: list<string>, kpi_templates: list<array<string, mixed>>, version: int} $type_snapshot
 */
class Goal extends Model
{
    protected $table = 'planning_goals';

    protected $guarded = ['id'];

    protected $casts = [
        'type_snapshot' => 'array',
        'status' => GoalStatus::class,
        'starts_on' => 'immutable_date',
        'ends_on' => 'immutable_date',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Track, $this> */
    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    /** @return BelongsTo<GoalType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(GoalType::class, 'goal_type_id');
    }

    /** @return HasMany<GoalVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(GoalVersion::class);
    }

    /** @return HasMany<Kpi, $this> */
    public function kpis(): HasMany
    {
        return $this->hasMany(Kpi::class)->chaperone('goal')->orderByDesc('is_primary')->orderBy('position');
    }

    /** @return HasMany<GoalStep, $this> */
    public function steps(): HasMany
    {
        return $this->hasMany(GoalStep::class)->chaperone('goal')->orderBy('position');
    }

    /** @return HasMany<Occurrence, $this> */
    public function occurrences(): HasMany
    {
        return $this->hasMany(Occurrence::class);
    }

    /** @return HasMany<Milestone, $this> */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->chaperone('goal')->orderBy('position');
    }

    /** @return HasMany<InboxItem, $this> */
    public function inboxItems(): HasMany
    {
        return $this->hasMany(InboxItem::class);
    }

    public function versionOn(CarbonImmutable $date): GoalVersion
    {
        $versions = $this->versions->sortBy('effective_from');

        return $versions->last(fn (GoalVersion $version): bool => $version->effective_from <= $date)
            ?? $versions->firstOrFail();
    }

    public function primaryKpi(): Kpi
    {
        return $this->kpis->firstOrFail('is_primary', true);
    }

    public function isPausedOn(CarbonImmutable $date): bool
    {
        return $this->versionOn($date)->is_paused;
    }

    public function covers(CarbonImmutable $date): bool
    {
        return $date->betweenIncluded($this->starts_on, $this->ends_on);
    }

    public function typeName(): string
    {
        return $this->type_snapshot['name'];
    }
}
