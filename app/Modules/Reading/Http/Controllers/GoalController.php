<?php

namespace App\Modules\Reading\Http\Controllers;

use App\Modules\Reading\Models\Book;
use App\Modules\Reading\Models\Finish;
use App\Modules\Reading\Models\Goal;
use App\Modules\Reading\Reports\GoalProgress;
use App\Modules\Reading\Reports\ReadingReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GoalController extends ReadingController
{
    public function index(Request $request, ReadingReport $report, GoalProgress $goals): Response
    {
        $user = $request->user();
        $today = $user->today();
        $year = $request->integer('ano', $today->year);
        abort_unless($year >= 1900 && $year <= $today->year, 404);

        return Inertia::render('Reading/Goals', [
            'today' => $today->toDateString(),
            'goal' => $goals->forYear($user, $year, $report->forPeriod($user, "$year-01-01", "$year-12-31")),
            'books' => Book::query()->whereBelongsTo($user)->orderBy('title')->get()->map(fn (Book $book): array => ['id' => $book->id, 'title' => $book->shortTitle()]),
            'finishes' => Finish::query()->where('user_id', $user->id)->where('year', $year)->with('book')->orderByDesc('finished_on')->orderByDesc('id')->get()
                ->map(fn (Finish $finish): array => [
                    'id' => $finish->id, 'book_id' => $finish->book_id, 'title' => $finish->book->shortTitle(),
                    'finished_on' => $finish->finished_on, 'estimated' => $finish->estimated,
                ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:1900,'.$user->today()->year],
            'minutes' => ['required', 'integer', 'between:1,1440'],
            'books' => ['required', 'integer', 'between:1,99999'],
        ], attributes: ['year' => 'ano', 'minutes' => 'minutos por dia', 'books' => 'livros por ano']);
        Goal::query()->updateOrCreate(['user_id' => $user->id, 'year' => $data['year']], ['minutes' => $data['minutes'], 'books' => $data['books']]);

        return back()->with('success', 'Meta de leitura salva.');
    }
}
