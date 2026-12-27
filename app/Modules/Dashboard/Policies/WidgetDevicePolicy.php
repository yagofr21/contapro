<?php

namespace App\Modules\Dashboard\Policies;

use App\Models\User;
use App\Modules\Dashboard\Models\WidgetDevice;

class WidgetDevicePolicy
{
    public function update(User $user, WidgetDevice $device): bool
    {
        return $device->user_id === $user->id;
    }

    public function delete(User $user, WidgetDevice $device): bool
    {
        return $device->user_id === $user->id;
    }
}
