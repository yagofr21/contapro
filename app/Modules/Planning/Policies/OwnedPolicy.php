<?php

namespace App\Modules\Planning\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Cada registro pertence a uma única pessoa e só ela pode ver ou alterar.
 */
class OwnedPolicy
{
    public function manage(User $user, Model $model): bool
    {
        return (int) $model->getAttribute('user_id') === $user->id;
    }
}
