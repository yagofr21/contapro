<?php

namespace App\Modules\Reading\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Posição e contador de tempo lidos do aparelho em uma sincronização. */
class KindleState extends Model
{
    public $timestamps = false;

    protected $table = 'reading_kindle_states';

    protected $guarded = ['id'];

    protected $casts = [
        'position' => 'integer',
        'furthest' => 'integer',
        'last_ms' => 'integer',
        'duration_ms' => 'integer',
        'words' => 'integer',
        'screen' => 'integer',
        'screens' => 'integer',
        'captured_at' => 'immutable_datetime',
    ];

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
