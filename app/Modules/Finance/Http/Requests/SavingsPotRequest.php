<?php

namespace App\Modules\Finance\Http\Requests;

use App\Enums\Currency;
use App\Http\Requests\NormalizesDecimalInput;
use App\Modules\Finance\Enums\CategoryType;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Models\SavingsPot;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavingsPotRequest extends FormRequest
{
    use NormalizesDecimalInput;

    public function authorize(): bool
    {
        $pot = $this->route('savingsPot');

        return ! $pot instanceof SavingsPot || $pot->user_id === $this->user()?->id;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'account_id' => [
                'required',
                'integer',
                Rule::exists('financial_accounts', 'id')->where(fn ($query) => $query
                    ->where('user_id', $this->user()?->id)
                    ->where('currency', Currency::BRL->value)
                    ->where('type', '!=', FinancialAccountType::CreditCard->value)
                    ->where('is_archived', false)
                    ->whereNull('deleted_at')),
                Rule::unique('savings_pots', 'account_id')->ignore($this->route('savingsPot')),
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query
                    ->where('user_id', $this->user()?->id)
                    ->where('type', CategoryType::Income->value)
                    ->whereNull('deleted_at')),
            ],
            'is_automatic' => ['required', 'boolean'],
            'cdi_percentage' => ['nullable', 'required_if_accepted:is_automatic', 'decimal:0,3', 'gt:0', 'max:1000'],
            'tax_rate' => ['required', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'account_id.unique' => 'Esta conta já está configurada como caixinha.',
            'cdi_percentage.required_if_accepted' => 'Informe o percentual do CDI para lançar automaticamente.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeDecimalInput(['cdi_percentage']);
    }
}
