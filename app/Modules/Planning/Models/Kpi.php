<?php

namespace App\Modules\Planning\Models;

use App\Modules\Finance\Models\FinancialGoal;
use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\KpiPeriod;
use App\Modules\Planning\Enums\KpiRole;
use App\Modules\Planning\Enums\KpiUnit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kpi extends Model
{
    protected $table = 'planning_kpis';

    protected $guarded = ['id'];

    protected $casts = [
        'role' => KpiRole::class,
        'is_primary' => 'boolean',
        'is_pinned' => 'boolean',
        'method' => KpiMethod::class,
        'unit' => KpiUnit::class,
        'period' => KpiPeriod::class,
    ];

    /** @return BelongsTo<Goal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /** @return HasMany<KpiVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(KpiVersion::class);
    }

    /** @return HasMany<Measurement, $this> */
    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class)->chaperone('kpi');
    }

    public function versionOn(CarbonImmutable $date): KpiVersion
    {
        $versions = $this->versions->sortBy('effective_from');

        return $versions->last(fn (KpiVersion $version): bool => $version->effective_from <= $date)
            ?? $versions->firstOrFail();
    }

    /** @return BelongsTo<FinancialGoal, $this> */
    public function financialGoal(): BelongsTo
    {
        return $this->belongsTo(FinancialGoal::class);
    }

    /** Nome do que a pessoa digita: o valor do dia, não o resultado calculado. */
    public function recordLabel(): string
    {
        return $this->method === KpiMethod::Sum ? str_replace([' registrados', ' registradas'], '', mb_strtolower($this->name)) : 'valor do dia';
    }
}
