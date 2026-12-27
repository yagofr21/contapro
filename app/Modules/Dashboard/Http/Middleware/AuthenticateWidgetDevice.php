<?php

namespace App\Modules\Dashboard\Http\Middleware;

use App\Modules\Dashboard\Models\WidgetDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateWidgetDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $device = $token === null ? null : WidgetDevice::query()
            ->with('user')
            ->where('token_hash', WidgetDevice::hashSecret($token))
            ->first();
        abort_if($device === null, 401, 'Aparelho desconectado.');

        if ($device->last_used_at === null || $device->last_used_at->lt(now()->subMinutes(5))) {
            $device->update(['last_used_at' => now()]);
        }
        $request->attributes->set('widgetDevice', $device);

        return $next($request);
    }
}
