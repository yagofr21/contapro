<?php

namespace App\Modules\Finance\Http\Requests;

use App\Enums\Currency;
use App\Http\Requests\NormalizesDecimalInput;
use App\Modules\Finance\Models\FinancialGoal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinancialGoalRequest extends FormRequest
{
    use NormalizesDecimalInput;

    public function authorize(): bool
    {
        $goal = $this->route('goal');

        return $goal instanceof FinancialGoal
            ? $this->user()?->can('update', $goal) === true
            : $this->user()?->can('create', FinancialGoal::class) === true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $ownedAccount = Rule::exists('financial_accounts', 'id')->where(fn ($query) => $query
            ->where('user_id', $this->user()?->id)
            ->where('currency', is_string($this->input('currency')) ? $this->input('currency') : '')
            ->whereNull('deleted_at'));

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'target_amount' => ['required', 'decimal:0,4', 'gt:0', 'max:999999999999999.9999'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'account_id' => ['nullable', 'prohibits:account_ids', 'integer', $ownedAccount],
            'account_ids' => ['sometimes', 'array', 'list'],
            'account_ids.*' => ['bail', 'required', 'integer', 'distinct', $ownedAccount],
            'target_date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, mixed> */
    public function goalData(): array
    {
        $data = $this->validated();
        if (isset($data['account_ids'])) {
            $data['account_id'] = array_shift($data['account_ids']);
            $data['additional_account_ids'] = $data['account_ids'];
            unset($data['account_ids']);
        }

        return $data;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeDecimalInput(['target_amount']);
    }
}
