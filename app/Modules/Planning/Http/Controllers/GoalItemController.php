<?php

namespace App\Modules\Planning\Http\Controllers;

use App\Models\User;
use App\Modules\Planning\Models\GoalStep;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Models\Milestone;
use App\Modules\Planning\Services\RecordService;
use App\Modules\Planning\Support\Decimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Etapas, passos curtos e indicadores fixados de uma meta.
 */
class GoalItemController extends PlanningController
{
    public function storeMilestone(Request $request, int $goal): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'], 'weight' => ['required', 'string', 'max:12'], 'due_on' => ['nullable', 'date_format:Y-m-d'],
        ], attributes: ['title' => 'nome da etapa', 'weight' => 'peso', 'due_on' => 'prazo']);
        $model = $this->findGoal($request->user(), $goal);
        $weight = $this->decimal($data['weight'], 'weight');
        $due = ($data['due_on'] ?? null) === null ? null : $this->date($data['due_on'], 'due_on');

        if (Decimal::of($weight)->compare(0) <= 0 || Decimal::of($weight)->compare(999999) > 0) {
            throw ValidationException::withMessages(['weight' => 'Informe um peso maior que zero.']);
        }

        if ($due !== null && ! $model->covers($due)) {
            throw ValidationException::withMessages(['due_on' => 'O prazo precisa ficar dentro do período da meta.']);
        }

        $model->milestones()->create(['title' => $data['title'], 'weight' => $weight, 'due_on' => $due, 'position' => $model->milestones->count()]);

        return back()->with('success', 'Etapa adicionada.');
    }

    public function toggleMilestone(Request $request, int $milestone, RecordService $records): RedirectResponse
    {
        $done = (bool) $request->validate(['done' => ['required', 'boolean']])['done'];
        $model = $this->milestone($request->user(), $milestone);
        $records->toggleMilestone($model, $done, $request->user()->today());

        return $done
            ? $this->undoable('Etapa concluída: '.$model->title, 'patch', route('planning.milestones.update', $model->id), ['done' => false])
            : back()->with('success', 'Etapa reaberta.');
    }

    public function destroyMilestone(Request $request, int $milestone): RedirectResponse
    {
        $model = $this->milestone($request->user(), $milestone);

        if ($model->completed_on !== null || $model->goal->milestones()->count() < 2) {
            throw ValidationException::withMessages(['milestones' => 'A meta precisa de ao menos uma etapa, e etapas concluídas ficam no histórico.']);
        }

        $model->delete();

        return back()->with('success', 'Etapa removida.');
    }

    public function storeStep(Request $request, int $goal): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:120']], attributes: ['title' => 'passo']);
        $model = $this->findGoal($request->user(), $goal);
        $model->steps()->create(['title' => $data['title'], 'position' => $model->steps->count()]);

        return back()->with('success', 'Passo adicionado.');
    }

    public function toggleStep(Request $request, int $step, RecordService $records): RedirectResponse
    {
        $done = (bool) $request->validate(['done' => ['required', 'boolean']])['done'];
        $records->toggleStep($this->step($request->user(), $step), $done, $request->user()->today());

        return back();
    }

    public function destroyStep(Request $request, int $step): RedirectResponse
    {
        $this->step($request->user(), $step)->delete();

        return back()->with('success', 'Passo removido.');
    }

    public function pin(Request $request, int $kpi): RedirectResponse
    {
        $pinned = (bool) $request->validate(['pinned' => ['required', 'boolean']])['pinned'];
        Kpi::query()->whereHas('goal', fn ($query) => $query->whereBelongsTo($request->user()))->findOrFail($kpi)->update(['is_pinned' => $pinned]);

        return back();
    }

    private function milestone(User $user, int $id): Milestone
    {
        return Milestone::query()->with('goal.user')->whereHas('goal', fn ($query) => $query->whereBelongsTo($user))->findOrFail($id);
    }

    private function step(User $user, int $id): GoalStep
    {
        return GoalStep::query()->with('goal.versions')->whereHas('goal', fn ($query) => $query->whereBelongsTo($user))->findOrFail($id);
    }
}
