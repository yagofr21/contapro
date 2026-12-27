<?php

namespace App\Modules\Reading\Services;

use App\Models\User;
use App\Modules\Reading\Models\Book;

/** Encontra ou cria livros pelo título, com ou sem o autor entre parênteses. */
class BookCatalog
{
    public function resolve(User $user, string $title): Book
    {
        $title = mb_substr(trim($title), 0, 500);
        $books = Book::query()->whereBelongsTo($user);
        $exact = (clone $books)->where('title', $title)->first();
        if ($exact !== null) {
            return $exact;
        }

        $base = $this->withoutAuthor($title);
        if ($base !== $title) {
            // O arquivo do Kindle traz só o título; as marcações trazem também o autor.
            $short = (clone $books)->where('title', $base)->first();
            if ($short !== null) {
                $short->update(['title' => $title]);

                return $short;
            }
        } else {
            $matches = (clone $books)->where('title', 'like', addcslashes($title, '%_\\').' (%')->get()
                ->filter(fn (Book $book): bool => $this->withoutAuthor($book->title) === $title);
            if ($matches->count() === 1) {
                return $matches->firstOrFail();
            }
        }

        return Book::query()->create(['user_id' => $user->id, 'title' => $title]);
    }

    private function withoutAuthor(string $title): string
    {
        return (string) preg_replace('/ \([^()]+\)$/u', '', $title);
    }
}
