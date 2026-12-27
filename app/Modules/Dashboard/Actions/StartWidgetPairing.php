<?php

namespace App\Modules\Dashboard\Actions;

use App\Models\User;
use App\Modules\Dashboard\Models\WidgetDevice;
use Illuminate\Support\Carbon;

class StartWidgetPairing
{
    /** Sem 0, O, 1, I e L, que se confundem ao digitar. */
    private const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * @param  array{name: string, hide_values: bool, financial_goal_id: int|null}  $data
     * @return array{device_id: int, code: string, expires_at: string}
     */
    public function handle(User $user, array $data): array
    {
        $user->widgetDevices()->whereNull('token_hash')->delete();

        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        $expiresAt = Carbon::now()->addMinutes(10);
        $device = $user->widgetDevices()->create([
            ...$data,
            'pairing_code_hash' => WidgetDevice::hashSecret($code),
            'pairing_expires_at' => $expiresAt,
        ]);

        return ['device_id' => $device->id, 'code' => $code, 'expires_at' => $expiresAt->toIso8601String()];
    }
}
