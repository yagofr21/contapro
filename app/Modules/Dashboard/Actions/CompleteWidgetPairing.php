<?php

namespace App\Modules\Dashboard\Actions;

use App\Modules\Dashboard\Models\WidgetDevice;
use Illuminate\Support\Str;

class CompleteWidgetPairing
{
    /** Troca o código pela chave do aparelho. A atualização condicional impede o uso duplo. */
    public function handle(string $code): ?string
    {
        $token = Str::random(64);
        $claimed = WidgetDevice::query()
            ->where('pairing_code_hash', WidgetDevice::hashSecret($code))
            ->where('pairing_expires_at', '>', now())
            ->whereNull('token_hash')
            ->update([
                'token_hash' => WidgetDevice::hashSecret($token),
                'pairing_code_hash' => null,
                'pairing_expires_at' => null,
                'paired_at' => now(),
            ]);

        return $claimed === 1 ? $token : null;
    }
}
