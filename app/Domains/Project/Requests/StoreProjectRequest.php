<?php

namespace App\Domains\Project\Requests;

use App\Domains\Project\Enums\ProjectStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('projects.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:40', 'unique:projects,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'background' => ['nullable', 'string'],
            'objectives' => ['nullable', 'string'],
            'expected_outputs' => ['nullable', 'string'],
            'expected_outcomes' => ['nullable', 'string'],
            'expected_impact' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', Rule::in(array_map(fn ($s) => $s->value, ProjectStatus::cases()))],
            'project_officer_id' => ['nullable', 'integer', 'exists:users,id'],
            'board_supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'total_budget' => ['nullable', 'numeric', 'min:0'],
            'target_beneficiaries' => ['nullable', 'integer', 'min:0'],
            'carbon_baseline_kg' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
