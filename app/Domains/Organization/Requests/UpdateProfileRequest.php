<?php

namespace App\Domains\Organization\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'domicile' => ['nullable', 'string', 'max:150'],
            'education' => ['nullable', 'string', 'max:180'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'organization_experience' => ['nullable', 'string', 'max:1500'],
            'interests' => ['nullable', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'avatar' => ['nullable', 'image', 'max:4096'],
        ];
    }
}
