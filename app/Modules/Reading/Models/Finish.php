<?php

namespace App\Modules\Reading\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conclusão de um livro em um ano. Sem data quando só o ano é conhecido.
 *
 * @property string|null $finished_on data no formato Y-m-d
 */
class Finish extends Model
{
    protected $table = 'reading_finishes';

    protected $guarded = ['id'];

    protected $casts = [
        'year' => 'integer',
        'estimated' => 'boolean',
    ];

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
