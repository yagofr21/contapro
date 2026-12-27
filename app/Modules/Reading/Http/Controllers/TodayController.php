<?php

namespace App\Modules\Reading\Http\Controllers;

use App\Modules\Reading\Enums\Shelf;
use App\Modules\Reading\Reports\GoalProgress;
use App\Modules\Reading\Reports\Library;
use App\Modules\Reading\Reports\ReadingReport;
use App\Modules\Reading\Services\ReviewDeck;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends ReadingController
{
    public function __invoke(Request $request, Library $library, ReadingReport $report, GoalProgress $goals, ReviewDeck $deck): Response
    {
        $user = $request->user();
        $today = $user->today();
        $cards = $library->cards($user);
        $week = $report->forPeriod($user, $today->subDays(6)->toDateString(), $today->toDateString());
        $quote = $deck->quoteOfTheDay($user);

        return Inertia::render('Reading/Today', [
            'today' => $today->toDateString(),
            'hasBooks' => $cards->isNotEmpty(),
            'current' => $cards->where('shelf', Shelf::Reading->value)->take(3)->values(),
            'days' => array_map(fn (string $date): array => ['date' => $date, 'ms' => $week->dayMs($date), 'active' => $week->isActive($date)], array_keys($week->days)),
            'streak' => $report->currentStreak($user),
            'goal' => $goals->forYear($user, $today->year, $week),
            'quote' => $quote === null ? null : ['body' => $quote->body, 'book_id' => $quote->book_id, 'title' => $quote->book->shortTitle()],
            'review' => ['pending' => $deck->pending($user)->count(), 'done' => $deck->doneToday($user)],
        ]);
    }
}
