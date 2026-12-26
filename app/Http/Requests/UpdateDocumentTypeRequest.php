<?php

namespace App\Http\Requests;

use App\ApplicantTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentTypeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255', Rule::unique('document_types', 'name')->ignore($this->route('id'))],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'applies_to' => ['sometimes', 'nullable', Rule::enum(ApplicantTypeEnum::class)],
            'is_required' => ['sometimes', 'boolean'],
            'has_expiry' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
