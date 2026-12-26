<?php

namespace App\Modules\Planning\Http\Controllers;

use App\Modules\Planning\Enums\InboxStatus;
use App\Modules\Planning\Models\InboxItem;
use App\Modules\Planning\Services\InboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

class InboxController extends PlanningController
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        // Uma ideia adiada volta à lista quando a data escolhida chega.
        InboxItem::query()->whereBelongsTo($user)->where('status', InboxStatus::Later)
            ->where('deferred_until', '<=', $user->today())->update(['status' => InboxStatus::Open, 'deferred_until' => null]);
        $current = InboxStatus::tryFrom($request->string('lista')->toString()) ?? InboxStatus::Open;
        $counts = InboxItem::query()->whereBelongsTo($user)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return $this->render($user, 'Inbox', [
            'current' => $current->value,
            'lists' => array_map(fn (InboxStatus $status): array => ['value' => $status->value, 'label' => $status->label(), 'count' => (int) ($counts[$status->value] ?? 0)], InboxStatus::cases()),
            'items' => InboxItem::query()->whereBelongsTo($user)->where('status', $current)->with('goal:id,title')->latest('id')->limit(300)->get()
                ->map(fn (InboxItem $item): array => [
                    'id' => $item->id, 'body' => $item->body, 'deferred_until' => $item->deferred_until?->toDateString(), 'goal' => $item->goal?->only(['id', 'title']),
                ]),
        ]);
    }

    public function store(Request $request, InboxService $inbox): RedirectResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:60000'], 'client_key' => ['required', 'uuid']], attributes: ['text' => 'ideia']);
        $count = $inbox->capture($request->user(), $data['text'], $data['client_key']);

        return back()->with('success', $count === 1 ? '1 ideia guardada.' : $count.' ideias guardadas.');
    }

    public function update(Request $request, int $item): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(InboxStatus::class)->except([InboxStatus::Converted])],
            'deferred_until' => ['nullable', 'date_format:Y-m-d'],
        ], attributes: ['deferred_until' => 'data']);
        $model = InboxItem::query()->whereBelongsTo($request->user())->where('status', '!=', InboxStatus::Converted)->findOrFail($item);
        $this->authorize('manage', $model);
        $status = InboxStatus::from($data['status']);
        $model->update(['status' => $status, 'deferred_until' => $status === InboxStatus::Later ? ($data['deferred_until'] ?? null) : null]);

        return back()->with('success', match ($status) {
            InboxStatus::Later => 'Ideia deixada para depois.',
            InboxStatus::Archived => 'Ideia arquivada.',
            default => 'Ideia de volta à lista.',
        });
    }
}
