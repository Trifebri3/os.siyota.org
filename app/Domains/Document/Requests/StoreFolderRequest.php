<?php

namespace App\Domains\Document\Requests;

use App\Domains\Document\Enums\ConfidentialityLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Enforced by FolderPolicy::create
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'parent_id' => ['nullable', 'integer', 'exists:folders,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'confidentiality_level' => ['required', Rule::in(array_map(fn ($c) => $c->value, ConfidentialityLevel::cases()))],
        ];
    }
}
