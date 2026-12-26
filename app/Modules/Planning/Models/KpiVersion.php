<?php

namespace App\Modules\Planning\Models;

use App\Modules\Planning\Enums\Distribution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, string>|null $monthly_plan
 */
class KpiVersion extends Model
{
    protected $table = 'planning_kpi_versions';

    protected $guarded = ['id'];

    protected $casts = [
        'effective_from' => 'immutable_date',
        'target' => 'decimal:4',
        'initial' => 'decimal:4',
        'range_min' => 'decimal:4',
        'range_max' => 'decimal:4',
        'distribution' => Distribution::class,
        'monthly_plan' => 'array',
    ];

    /** @return BelongsTo<Kpi, $this> */
    public function kpi(): BelongsTo
    {
        return $this->belongsTo(Kpi::class);
    }
}
