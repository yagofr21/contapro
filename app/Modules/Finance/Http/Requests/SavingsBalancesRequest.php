<?php

namespace App\Modules\Finance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavingsBalancesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'balances' => ['required', 'array', 'min:1', 'max:100'],
            'balances.*.savings_pot_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('savings_pots', 'id')->where(fn ($query) => $query
                    ->where('user_id', $this->user()?->id)
                    ->whereIn('account_id', $this->user()?->financialAccounts()->where('is_archived', false)->pluck('id') ?? [])),
            ],
            'balances.*.balance' => ['required', 'decimal:0,4', 'min:0', 'max:999999999999999.9999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'balances.required' => 'Informe o saldo de pelo menos uma caixinha.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['balances.*.balance' => 'saldo'];
    }
}
