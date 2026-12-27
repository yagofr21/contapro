<?php

namespace App\Modules\Reading\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sessão de leitura registrada à mão. */
class Session extends Model
{
    protected $table = 'reading_sessions';

    protected $guarded = ['id'];

    protected $casts = [
        'minutes' => 'integer',
        'page' => 'integer',
        'read_at' => 'immutable_datetime',
    ];

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
