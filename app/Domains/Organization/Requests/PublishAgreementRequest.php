<?php

namespace App\Domains\Organization\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublishAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('agreements.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'string', 'max:32'],
            'title' => ['required', 'string', 'max:255'],
            'rights_content' => ['required', 'string'],
            'obligations_content' => ['required', 'string'],
            'code_of_conduct' => ['required', 'string'],
            'confidentiality_content' => ['required', 'string'],
        ];
    }
}
