<?php

namespace App\Modules\Reading\Http\Controllers;

use App\Models\User;
use App\Modules\Reading\Enums\Shelf;
use App\Modules\Reading\Models\Book;
use App\Modules\Reading\Models\Highlight;
use App\Modules\Reading\Models\KindleState;
use App\Modules\Reading\Models\Session;
use App\Modules\Reading\Reports\Library;
use App\Modules\Reading\Services\CoverStorage;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends ReadingController
{
    public function index(Request $request, Library $library): Response
    {
        $user = $request->user();
        $search = mb_substr($request->string('busca')->trim()->toString(), 0, 100);
        $cards = $library->cards($user);
        if ($search !== '') {
            $ids = $this->matching($user, $search);
            $cards = $cards->filter(fn (array $card): bool => isset($ids[$card['id']]));
        }
        $current = Shelf::tryFrom($request->string('estante')->toString());

        return Inertia::render('Reading/Books/Index', [
            'search' => $search,
            'current' => $current?->value,
            'total' => $cards->count(),
            'shelves' => array_map(fn (Shelf $shelf): array => ['value' => $shelf->value, 'label' => $shelf->label(), 'count' => $cards->where('shelf', $shelf->value)->count()], Shelf::cases()),
            'books' => ($current === null ? $cards : $cards->where('shelf', $current->value))->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $book = Book::query()->create($this->validated($request, $user) + ['user_id' => $user->id]);

        return to_route('reading.books.show', $book->id)->with('success', 'Livro adicionado.');
    }

    public function show(Request $request, int $book, Library $library): Response
    {
        $user = $request->user();
        $model = $this->findBook($user, $book);
        $states = $model->kindleStates()->orderByDesc('captured_at')->orderByDesc('id')->limit(50)->get();
        $zone = $user->localTimezone();

        return Inertia::render('Reading/Books/Show', [
            'today' => $user->today()->toDateString(),
            'book' => $library->cards($user)->firstWhere('id', $model->id) + [
                'full_title' => $model->title, 'page' => $model->page, 'total_pages' => $model->total_pages,
            ],
            'finishes' => $model->finishes()->orderByDesc('year')->get(['id', 'year', 'finished_on', 'estimated']),
            'states' => $states->map(fn (KindleState $state): array => [
                'id' => $state->id, 'captured_at' => $state->captured_at->setTimezone($zone)->format('d/m/Y H:i'),
                'last_read' => $state->last_ms === null ? null : CarbonImmutable::createFromTimestampMs($state->last_ms, $zone)->format('d/m/Y H:i'),
                'screen' => $state->screen, 'screens' => $state->screens, 'position' => $state->position, 'ms' => $state->duration_ms,
                'words_per_minute' => $state->words && $state->duration_ms >= 60000 ? (int) round(60000 * $state->words / $state->duration_ms) : null,
            ]),
            'sessions' => $model->sessions()->orderByDesc('read_at')->limit(50)->get()->map(fn (Session $session): array => [
                'id' => $session->id, 'date' => $session->read_at->setTimezone($zone)->toDateString(), 'minutes' => $session->minutes, 'page' => $session->page,
            ]),
            'highlights' => $model->highlights()->orderBy('id')->limit(1000)->get()->map(fn (Highlight $highlight): array => [
                'id' => $highlight->id, 'kind' => $highlight->kind->value, 'kind_label' => $highlight->kind->label(),
                'body' => $highlight->body, 'metadata' => ltrim($highlight->metadata, '- '),
            ]),
        ]);
    }

    public function update(Request $request, int $book): RedirectResponse
    {
        $model = $this->findBook($request->user(), $book);
        $model->update($this->validated($request, $request->user(), $model));

        return back()->with('success', 'Livro atualizado.');
    }

    public function destroy(Request $request, int $book, CoverStorage $covers): RedirectResponse
    {
        $model = $this->findBook($request->user(), $book);
        $model->delete();
        $covers->delete($model);

        return to_route('reading.books.index')->with('success', 'Livro removido.');
    }

    public function read(Request $request, int $book): RedirectResponse
    {
        $user = $request->user();
        $model = $this->findBook($user, $book);
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1970-01-02', 'before_or_equal:'.$user->today()->toDateString()],
            'minutes' => ['required', 'integer', 'between:0,1440'],
            'page' => ['required', 'integer', 'between:0,'.($model->total_pages ?? 99999)],
            'client_key' => ['required', 'uuid'],
        ], attributes: ['date' => 'data', 'minutes' => 'minutos', 'page' => 'página']);

        // Uma leitura de outro dia entra ao meio-dia, longe das viradas de data.
        $readAt = $data['date'] === $user->today()->toDateString() ? $user->localNow() : CarbonImmutable::parse($data['date'].' 12:00', $user->localTimezone());
        $readAt = $readAt->setTimezone(config('app.timezone'));
        DB::transaction(function () use ($model, $data, $readAt): void {
            $isLatest = $model->sessions()->where('read_at', '>', $readAt)->doesntExist();
            $session = Session::query()->firstOrCreate(
                ['user_id' => $model->user_id, 'client_key' => $data['client_key']],
                ['book_id' => $model->id, 'minutes' => $data['minutes'], 'page' => $data['page'], 'read_at' => $readAt],
            );
            if ($session->wasRecentlyCreated && $isLatest) {
                $model->update(['page' => $data['page']]);
            }
        });

        return back()->with('success', 'Leitura registrada.');
    }

    public function forget(Request $request, int $session): RedirectResponse
    {
        Session::query()->where('user_id', $request->user()->id)->findOrFail($session)->delete();

        return back()->with('success', 'Registro removido.');
    }

    /** @return array{title: string, total_pages: int|null} */
    private function validated(Request $request, User $user, ?Book $book = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:500', Rule::unique('reading_books')->where('user_id', $user->id)->ignore($book)],
            'total_pages' => ['nullable', 'integer', 'between:'.max(1, $book->page ?? 1).',99999'],
        ], attributes: ['title' => 'título', 'total_pages' => 'total de páginas']) + ['total_pages' => null];
    }

    /** @return array<int, true> livros com o termo no título ou em uma marcação, sem diferenciar acentos */
    private function matching(User $user, string $search): array
    {
        $term = $this->plain($search);
        $ids = [];
        foreach (Book::query()->whereBelongsTo($user)->get(['id', 'title']) as $book) {
            if (str_contains($this->plain($book->title), $term)) {
                $ids[$book->id] = true;
            }
        }
        foreach (Highlight::query()->where('user_id', $user->id)->whereNotIn('book_id', array_keys($ids))->select(['id', 'book_id', 'body'])->lazyById(500) as $highlight) {
            if (str_contains($this->plain($highlight->body), $term)) {
                $ids[$highlight->book_id] = true;
            }
        }

        return $ids;
    }

    private function plain(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }
}
