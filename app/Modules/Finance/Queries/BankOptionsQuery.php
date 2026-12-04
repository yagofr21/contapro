<?php

namespace App\Modules\Finance\Queries;

use App\Models\User;
use App\Modules\Finance\Models\Bank;
use Illuminate\Support\Collection;

class BankOptionsQuery
{
    /**
     * @return Collection<int, array{value: string, label: string, color: string, initials: string}>
     */
    public function active(User $user): Collection
    {
        return Bank::query()
            ->visibleTo($user)
            ->where('is_active', true)
            ->orderBy('label')
            ->get()
            ->map(fn (Bank $bank): array => [
                'value' => $bank->code,
                'label' => $bank->label,
                'color' => $bank->color,
                'initials' => $bank->initials,
            ]);
    }
}
