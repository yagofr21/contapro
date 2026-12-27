<?php

namespace App\Modules\Reading\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Reading\Models\Book;

/** Base das telas de leitura. O que é de outra pessoa responde 404. */
abstract class ReadingController extends Controller
{
    protected function findBook(User $user, int $id): Book
    {
        $book = Book::query()->whereBelongsTo($user)->findOrFail($id);
        $this->authorize('manage', $book);

        return $book;
    }
}
