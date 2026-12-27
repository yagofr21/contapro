<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Actions\CompleteWidgetPairing;
use App\Modules\Dashboard\Models\WidgetDevice;
use App\Modules\Dashboard\Queries\WidgetSummaryQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WidgetApiController extends Controller
{
    public function pair(Request $request, CompleteWidgetPairing $action): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        $code = (string) preg_replace('/[^A-Z0-9]/', '', $request->string('code')->upper()->toString());
        $token = $action->handle($code) ?? throw ValidationException::withMessages([
            'code' => 'Código inválido ou expirado. Gere outro no ContaPro.',
        ]);

        return response()->json(['token' => $token], 201)->header('Cache-Control', 'no-store');
    }

    public function summary(Request $request, WidgetSummaryQuery $query): JsonResponse
    {
        /** @var WidgetDevice $device */
        $device = $request->attributes->get('widgetDevice');

        return response()->json($query->forDevice($device))->header('Cache-Control', 'no-store');
    }
}
