<?php

namespace App\Modules\Planning\Http\Controllers;

use App\Modules\Planning\Models\Preference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class PreferenceController extends PlanningController
{
    public function edit(Request $request): Response
    {
        return $this->render($request->user(), 'Preferences', [
            'preferences' => Preference::for($request->user())->only(['review_day', 'review_time', 'review_reminder']),
            'timezone' => $request->user()->localTimezone(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Preference::for($request->user())->update($request->validate([
            'review_day' => ['required', 'in:sunday,monday'],
            'review_time' => ['required', 'date_format:H:i'],
            'review_reminder' => ['required', 'boolean'],
        ], attributes: ['review_time' => 'horário']));

        return back()->with('success', 'Preferências salvas.');
    }
}
