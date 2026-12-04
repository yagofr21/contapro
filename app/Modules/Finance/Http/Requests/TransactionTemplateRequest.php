<?php

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Finance\Models\TransactionTemplate;

class TransactionTemplateRequest extends TransactionRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');

        return $template instanceof TransactionTemplate
            ? $template->user_id === $this->user()?->id
            : parent::authorize();
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [...array_intersect_key(parent::rules(), array_flip([
            'type', 'account_id', 'destination_account_id', 'category_id',
        ])), 'name' => ['required', 'string', 'max:100']];
    }
}
