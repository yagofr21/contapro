<?php

namespace App\Modules\Planning\Http\Controllers;

use App\Models\User;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Models\Measurement;
use App\Modules\Planning\Services\RecordService;
use App\Modules\Planning\Support\Decimal;
use App\Modules\Planning\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RecordController extends PlanningController
{
    public function __construct(private readonly RecordService $records) {}

    public function complete(Request $request, int $goal): RedirectResponse
    {
        $model = $this->findGoal($request->user(), $goal);
        $date = $request->filled('date') ? $this->date($request->input('date')) : $request->user()->today();
        $this->records->complete($model, $date);

        return $this->undoable('Ação concluída: '.$model->title, 'delete', route('planning.occurrences.destroy', [$model->id, $date->toDateString()]));
    }

    public function undo(Request $request, int $goal, string $date): RedirectResponse
    {
        $this->records->undo($this->findGoal($request->user(), $goal), $this->date($date));

        return back()->with('success', 'Conclusão desfeita.');
    }

    public function measure(Request $request, int $kpi): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:in,out'], 'note' => ['nullable', 'string', 'max:160'], 'client_key' => ['required', 'uuid'],
        ], attributes: ['note' => 'observação']);
        $model = Kpi::query()->with(['versions', 'goal.user'])->whereHas('goal', fn ($query) => $query->whereBelongsTo($request->user()))->findOrFail($kpi);
        $value = $this->decimal($request->input('value'), 'value');

        if ($data['kind'] === 'out') {
            $value = Decimal::normalize(Decimal::of($value)->mul(-1));
        }

        $item = $this->records->measure($model, $this->date($request->input('date')), $value, $data['client_key'], $data['note'] ?? null);

        return $this->undoable('Registrado: '.Format::value($value, $model).' em '.$model->name, 'delete', route('planning.measurements.destroy', $item->id));
    }

    public function correct(Request $request, int $measurement): RedirectResponse
    {
        $this->records->correct($this->measurement($request->user(), $measurement), $this->date($request->input('date')), $this->decimal($request->input('value'), 'value'));

        return back()->with('success', 'Registro corrigido.');
    }

    public function void(Request $request, int $measurement): RedirectResponse
    {
        $this->records->void($this->measurement($request->user(), $measurement));

        return back()->with('success', 'Registro removido do cálculo.');
    }

    public function restore(Request $request, int $measurement): RedirectResponse
    {
        $this->records->void($this->measurement($request->user(), $measurement), false);

        return back()->with('success', 'Registro restaurado.');
    }

    private function measurement(User $user, int $id): Measurement
    {
        return Measurement::query()->with('kpi.goal.user')->whereHas('kpi.goal', fn ($query) => $query->whereBelongsTo($user))->findOrFail($id);
    }
}
