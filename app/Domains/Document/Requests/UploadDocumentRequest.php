<?php

namespace App\Domains\Document\Requests;

use App\Domains\Document\Enums\ConfidentialityLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Enforced by FolderPolicy::upload
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:64'],
            'confidentiality_level' => ['nullable', Rule::in(array_map(fn ($c) => $c->value, ConfidentialityLevel::cases()))],
            'change_notes' => ['nullable', 'string', 'max:500'],
            'file' => [
                'required',
                'file',
                'max:25600', // 25MB
                'mimes:pdf,doc,docx,xls,xlsx,csv,ppt,pptx,jpg,jpeg,png,webp,mp4,webm,txt',
            ],
        ];
    }
}
