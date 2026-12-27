<?php

namespace App\Modules\Reading\Models;

use App\Models\User;
use Database\Factories\ReadingBookFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(ReadingBookFactory::class)]
class Book extends Model
{
    /** @use HasFactory<ReadingBookFactory> */
    use HasFactory;

    protected $table = 'reading_books';

    protected $guarded = ['id'];

    protected $attributes = ['page' => 0, 'finish_dismissed' => false];

    protected $casts = [
        'page' => 'integer',
        'total_pages' => 'integer',
        'finish_dismissed' => 'boolean',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Highlight, $this> */
    public function highlights(): HasMany
    {
        return $this->hasMany(Highlight::class);
    }

    /** @return HasMany<Session, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    /** @return HasMany<KindleState, $this> */
    public function kindleStates(): HasMany
    {
        return $this->hasMany(KindleState::class);
    }

    /** @return HasMany<Finish, $this> */
    public function finishes(): HasMany
    {
        return $this->hasMany(Finish::class);
    }

    /** Título sem os sufixos que as lojas e conversores acrescentam ao nome do arquivo. */
    public function shortTitle(): string
    {
        $title = trim((string) preg_replace('/\s*\(z-library.*$|\s*\(Portuguese Edition\).*$/iu', '', $this->title));

        return $title === '' ? $this->title : $title;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path === null ? null : route('reading.covers.show', ['book' => $this->id, 'v' => substr(sha1($this->cover_path), 0, 10)]);
    }
}
