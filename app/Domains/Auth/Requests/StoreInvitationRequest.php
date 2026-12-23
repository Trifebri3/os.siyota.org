<?php

namespace App\Domains\Auth\Requests;

use App\Domains\Auth\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('invitations.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'role_name' => ['required', 'string', Rule::in(RoleName::allValues())],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'project_id' => ['nullable', 'integer'],
            'program_id' => ['nullable', 'integer'],
        ];
    }
}
