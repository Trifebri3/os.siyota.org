<?php

namespace App\Domains\Program\Requests;

use App\Domains\Program\Enums\ProgramStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Enforced by ProgramPolicy::create in controller
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $projectId = $this->route('project')?->id;

        return [
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('programs', 'code')->where('project_id', $projectId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'objectives' => ['nullable', 'string'],
            'targets_summary' => ['nullable', 'string'],
            'program_leader_id' => ['nullable', 'integer', 'exists:users,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget_allocation' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', Rule::in(array_map(fn ($s) => $s->value, ProgramStatus::cases()))],
        ];
    }
}
