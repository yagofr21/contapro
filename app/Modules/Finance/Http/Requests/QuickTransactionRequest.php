<?php

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Finance\Models\TransactionTemplate;

class QuickTransactionRequest extends TransactionRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');

        return $template instanceof TransactionTemplate && $template->user_id === $this->user()?->id;
    }

    protected function prepareForValidation(): void
    {
        $template = $this->route('template');
        if ($template instanceof TransactionTemplate) {
            $this->merge([
                ...$template->only(['type', 'account_id', 'destination_account_id', 'category_id']),
                'description' => null,
                'forecast_nature' => null,
                'install_in' => false,
                'total_count' => null,
                'first_installment_date' => null,
            ]);
        }
        parent::prepareForValidation();
    }
}
