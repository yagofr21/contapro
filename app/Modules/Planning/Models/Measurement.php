<?php

namespace App\Modules\Planning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Measurement extends Model
{
    protected $table = 'planning_measurements';

    protected $guarded = ['id'];

    protected $casts = [
        'measured_on' => 'immutable_date',
        'value' => 'decimal:4',
        'voided_at' => 'immutable_datetime',
    ];

    /** @return BelongsTo<Kpi, $this> */
    public function kpi(): BelongsTo
    {
        return $this->belongsTo(Kpi::class);
    }
}
