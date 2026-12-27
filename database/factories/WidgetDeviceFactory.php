<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Dashboard\Models\WidgetDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WidgetDevice> */
class WidgetDeviceFactory extends Factory
{
    protected $model = WidgetDevice::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'iPhone',
            'hide_values' => false,
            'paired_at' => now(),
        ];
    }

    public function withToken(string $token): static
    {
        return $this->state(['token_hash' => WidgetDevice::hashSecret($token)]);
    }

    public function awaitingPairing(string $code): static
    {
        return $this->state([
            'pairing_code_hash' => WidgetDevice::hashSecret($code),
            'pairing_expires_at' => now()->addMinutes(10),
            'paired_at' => null,
        ]);
    }
}
