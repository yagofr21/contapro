<?php

namespace App\Modules\Planning\Http\Requests;

use App\Modules\Planning\Services\TypeCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GoalTypeRequest extends FormRequest
{
    use ValidatesKpis;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('planning_goal_types', 'name')->where('user_id', $this->user()?->id)->ignore((int) $this->route('type'))],
            'description' => ['required', 'string', 'max:255'],
            'fields' => ['present', 'array', 'list'],
            'fields.*' => [Rule::in(array_keys(TypeCatalog::FIELDS))],
        ] + $this->kpiRules();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nome', 'description' => 'descrição'] + $this->kpiAttributes();
    }

    /** @return array{name: string, description: string, fields: list<string>, kpi_templates: list<array<string, mixed>>} */
    public function typeData(): array
    {
        return [
            'name' => $this->validated('name'),
            'description' => $this->validated('description'),
            'fields' => $this->validated('fields'),
            'kpi_templates' => $this->normalizedKpis(),
        ];
    }
}
