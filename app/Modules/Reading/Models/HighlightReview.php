<?php

namespace App\Modules\Reading\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $reviewed_on data no formato Y-m-d
 * @property string $due_on data no formato Y-m-d
 */
class HighlightReview extends Model
{
    protected $table = 'reading_highlight_reviews';

    protected $guarded = ['id'];

    protected $casts = ['interval_days' => 'integer'];

    /** @return BelongsTo<Highlight, $this> */
    public function highlight(): BelongsTo
    {
        return $this->belongsTo(Highlight::class);
    }
}
