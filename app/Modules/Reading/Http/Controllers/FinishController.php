<?php

namespace App\Modules\Reading\Http\Controllers;

use App\Modules\Reading\Models\Finish;
use App\Modules\Reading\Services\FinishService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FinishController extends ReadingController
{
    public function store(Request $request, int $book, FinishService $finishes): RedirectResponse
    {
        $user = $request->user();
        $model = $this->findBook($user, $book);
        $data = $request->validate([
            'finished_on' => ['nullable', 'required_without:year', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.$user->today()->toDateString()],
            'year' => ['nullable', 'integer', 'between:1900,'.$user->today()->year],
        ], attributes: ['finished_on' => 'data', 'year' => 'ano']);
        $date = $data['finished_on'] ?? null;
        $finishes->finish($model, $date === null ? (int) $data['year'] : (int) substr($date, 0, 4), $date);

        return back()->with('success', 'Conclusão registrada.');
    }

    public function destroy(Request $request, int $finish, FinishService $finishes): RedirectResponse
    {
        $finishes->undo(Finish::query()->where('user_id', $request->user()->id)->findOrFail($finish));

        return back()->with('success', 'Conclusão desfeita. O livro continua na biblioteca.');
    }
}
