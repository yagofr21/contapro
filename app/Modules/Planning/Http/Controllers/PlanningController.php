<?php

namespace App\Modules\Planning\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\Preference;
use App\Modules\Planning\Progress\GoalProgress;
use App\Modules\Planning\Services\ReviewService;
use App\Modules\Planning\Support\Decimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * Base das telas do módulo. Toda busca parte da pessoa autenticada; o que é de outra responde 404.
 */
abstract class PlanningController extends Controller
{
    /** @param array<string, mixed> $props */
    protected function render(User $user, string $page, array $props = []): Response
    {
        $due = Preference::for($user)->review_reminder ? app(ReviewService::class)->due($user) : null;

        return Inertia::render('Planning/'.$page, $props + [
            'today' => $user->today()->toDateString(),
            'dueReview' => $due === null ? null : ['week' => $due->start->toDateString(), 'label' => $due->label()],
            'undo' => session('planning_undo'),
        ]);
    }

    /**
     * Volta à tela com a opção de desfazer.
     *
     * @param  array<string, mixed>  $data
     */
    protected function undoable(string $message, string $method, string $url, array $data = []): RedirectResponse
    {
        return back()->with('planning_undo', compact('message', 'method', 'url', 'data') + ['key' => uniqid()]);
    }

    protected function findGoal(User $user, int $id): Goal
    {
        $goal = app(GoalProgress::class)->load($user, fn ($query) => $query->whereKey($id))->first()
            ?? throw (new ModelNotFoundException)->setModel(Goal::class, [$id]);
        $this->authorize('manage', $goal);

        return $goal;
    }

    protected function decimal(mixed $input, string $field): string
    {
        try {
            return Decimal::parse(is_scalar($input) ? (string) $input : '');
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([$field => $exception->getMessage()]);
        }
    }

    protected function date(mixed $input, string $field = 'date'): CarbonImmutable
    {
        $date = is_string($input) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $input) === 1 ? CarbonImmutable::createFromFormat('!Y-m-d', $input) : null;

        if ($date === null || $date->toDateString() !== $input) {
            throw ValidationException::withMessages([$field => 'Informe uma data válida.']);
        }

        return $date;
    }
}
