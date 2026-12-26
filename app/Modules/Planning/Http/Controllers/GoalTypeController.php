<?php

namespace App\Modules\Planning\Http\Controllers;

use App\Models\User;
use App\Modules\Planning\Http\Requests\GoalTypeRequest;
use App\Modules\Planning\Models\GoalType;
use App\Modules\Planning\Models\Preference;
use App\Modules\Planning\Services\TypeCatalog;
use App\Modules\Planning\Support\KpiOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class GoalTypeController extends PlanningController
{
    public function index(Request $request): Response
    {
        Preference::for($request->user());

        return $this->render($request->user(), 'Types', [
            'types' => GoalType::query()->whereBelongsTo($request->user())->orderByDesc('is_active')->orderBy('id')
                ->get(['id', 'name', 'description', 'fields', 'kpi_templates', 'is_active']),
            'openType' => session('planning_type'),
            'options' => KpiOptions::all(),
        ]);
    }

    public function duplicate(Request $request, int $type, TypeCatalog $catalog): RedirectResponse
    {
        $copy = $catalog->duplicate($this->type($request->user(), $type));

        return back()->with('success', 'Cópia criada. Ajuste o que precisar e salve.')->with('planning_type', $copy->id);
    }

    public function update(GoalTypeRequest $request, int $type, TypeCatalog $catalog): RedirectResponse
    {
        $catalog->update($this->type($request->user(), $type), $request->typeData());

        return back()->with('success', 'Tipo salvo. Vale para as próximas metas.');
    }

    public function toggle(Request $request, int $type): RedirectResponse
    {
        $active = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];
        $this->type($request->user(), $type)->update(['is_active' => $active]);

        return back()->with('success', $active ? 'Tipo disponível para novas metas.' : 'Tipo desativado para novas metas. As existentes continuam iguais.');
    }

    private function type(User $user, int $id): GoalType
    {
        $type = GoalType::query()->whereBelongsTo($user)->findOrFail($id);
        $this->authorize('manage', $type);

        return $type;
    }
}
