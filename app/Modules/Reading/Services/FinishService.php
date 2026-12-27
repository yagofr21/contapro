<?php

namespace App\Modules\Reading\Services;

use App\Modules\Reading\Models\Book;
use App\Modules\Reading\Models\Finish;
use Illuminate\Support\Facades\DB;

class FinishService
{
    /** Registra a conclusão; sem data, só o ano é guardado. Substitui estimativas do Kindle. */
    public function finish(Book $book, int $year, ?string $date): void
    {
        DB::transaction(function () use ($book, $year, $date): void {
            $book->finishes()->where('estimated', true)->where('year', '!=', $year)->delete();
            $book->finishes()->updateOrCreate(['year' => $year], ['user_id' => $book->user_id, 'finished_on' => $date, 'estimated' => false]);
            $book->update(['finish_dismissed' => false]);
        });
    }

    /** Desfaz e impede que uma nova importação recrie a conclusão. */
    public function undo(Finish $finish): void
    {
        DB::transaction(function () use ($finish): void {
            $finish->book()->update(['finish_dismissed' => true]);
            $finish->delete();
        });
    }
}
