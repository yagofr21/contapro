<?php

namespace App\Modules\Dashboard\Http\Requests;

use App\Modules\Dashboard\Models\WidgetDevice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WidgetDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $device = $this->route('device');

        return ! $device instanceof WidgetDevice || $this->user()?->can('update', $device) === true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'hide_values' => ['required', 'boolean'],
            'financial_goal_id' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('financial_goals', 'id')->where('user_id', $this->user()?->id),
            ],
            ...($this->isMethod('post') ? ['password' => ['required', 'current_password']] : []),
        ];
    }

    /** @return array{name: string, hide_values: bool, financial_goal_id: int|null} */
    public function deviceData(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'hide_values' => $this->boolean('hide_values'),
            'financial_goal_id' => $this->filled('financial_goal_id') ? $this->integer('financial_goal_id') : null,
        ];
    }
}
