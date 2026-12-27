<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Actions\StartWidgetPairing;
use App\Modules\Dashboard\Http\Requests\WidgetDeviceRequest;
use App\Modules\Dashboard\Models\WidgetDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WidgetDeviceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profile/Widgets', [
            'devices' => fn () => $user->widgetDevices()->whereNotNull('token_hash')->latest('paired_at')->get()
                ->map(fn (WidgetDevice $device): array => [
                    'id' => $device->id,
                    'name' => $device->name,
                    'hide_values' => $device->hide_values,
                    'financial_goal_id' => $device->financial_goal_id,
                    'paired_at' => $device->paired_at?->toIso8601String(),
                    'last_used_at' => $device->last_used_at?->toIso8601String(),
                ])->all(),
            'goals' => fn () => $user->financialGoals()->orderBy('name')->get(['id', 'name']),
            'pairing' => $request->session()->get('widgetPairing'),
        ]);
    }

    public function store(WidgetDeviceRequest $request, StartWidgetPairing $action): RedirectResponse
    {
        return to_route('widgets.index')
            ->with('widgetPairing', $action->handle($request->user(), $request->deviceData()));
    }

    public function update(WidgetDeviceRequest $request, WidgetDevice $device): RedirectResponse
    {
        $device->update($request->deviceData());

        return to_route('widgets.index')->with('success', 'Widget atualizado.');
    }

    public function destroy(WidgetDevice $device): RedirectResponse
    {
        $this->authorize('delete', $device);
        $device->delete();

        return to_route('widgets.index')->with('success', 'Aparelho desconectado.');
    }
}
