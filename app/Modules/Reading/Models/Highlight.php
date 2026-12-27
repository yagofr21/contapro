<?php

namespace App\Modules\Reading\Models;

use App\Modules\Reading\Enums\HighlightKind;
use Database\Factories\ReadingHighlightFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string|null $marked_on data no formato Y-m-d
 */
#[UseFactory(ReadingHighlightFactory::class)]
class Highlight extends Model
{
    /** @use HasFactory<ReadingHighlightFactory> */
    use HasFactory;

    protected $table = 'reading_highlights';

    protected $guarded = ['id'];

    protected $casts = ['kind' => HighlightKind::class];

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /** @return HasOne<HighlightReview, $this> */
    public function review(): HasOne
    {
        return $this->hasOne(HighlightReview::class);
    }

    /** Identifica a marcação da mesma forma no arquivo do Kindle e no backup do ReadFlow. */
    public static function fingerprint(string $title, string $metadata, string $body): string
    {
        return hash('sha256', implode("\n", [$title, $metadata, $body]));
    }
}
