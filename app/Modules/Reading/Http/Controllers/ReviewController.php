<?php

namespace App\Modules\Reading\Http\Controllers;

use App\Modules\Reading\Enums\ReviewRating;
use App\Modules\Reading\Models\HighlightReview;
use App\Modules\Reading\Services\ReviewDeck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends ReadingController
{
    public function index(Request $request, ReviewDeck $deck): Response
    {
        $user = $request->user();
        $pending = $deck->pending($user);
        $card = $pending->first();
        $done = $deck->doneToday($user);

        return Inertia::render('Reading/Review', [
            'done' => $done,
            'total' => $done + $pending->count(),
            'nextDue' => $deck->nextDue($user),
            'card' => $card === null ? null : [
                'id' => $card->id, 'title' => $card->book->shortTitle(), 'body' => $card->body, 'metadata' => ltrim($card->metadata, '- '),
                'hint' => Str::wordCount($card->body) > 8 ? Str::words($card->body, 5, '…') : null,
                'question' => $card->review?->question, 'reflection' => $card->review?->reflection,
                'related' => $deck->related($card),
                'ratings' => array_map(fn (ReviewRating $rating): array => [
                    'value' => $rating->value, 'label' => $rating->label(), 'days' => $rating->nextInterval($card->review->interval_days ?? 0),
                ], ReviewRating::cases()),
            ],
            'saved' => HighlightReview::query()->where('user_id', $user->id)->with('highlight.book')->orderByDesc('reviewed_on')->orderByDesc('id')->limit(100)->get()
                ->map(fn (HighlightReview $review): array => [
                    'id' => $review->id, 'title' => $review->highlight->book->shortTitle(), 'body' => $review->highlight->body,
                    'question' => $review->question, 'reflection' => $review->reflection, 'due_on' => $review->due_on,
                ]),
        ]);
    }

    public function store(Request $request, int $highlight, ReviewDeck $deck): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', Rule::enum(ReviewRating::class)],
            'question' => ['nullable', 'string', 'max:500'],
            'reflection' => ['nullable', 'string', 'max:5000'],
        ], attributes: ['rating' => 'avaliação', 'question' => 'pergunta', 'reflection' => 'reflexão']);
        $due = $deck->review($request->user(), $highlight, ReviewRating::from($data['rating']), $data['question'] ?? null, $data['reflection'] ?? null);

        return $due === null
            ? to_route('reading.review')->with('error', 'A fila mudou. Confira o destaque atual.')
            : to_route('reading.review')->with('success', 'Revisão salva. O trecho volta em '.date('d/m/Y', (int) strtotime($due)).'.');
    }
}
