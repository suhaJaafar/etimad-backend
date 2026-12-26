<?php

namespace App\Http\Requests;

use App\ApplicantTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentTypeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. applies_to is 1 for companies, 2 for offices, null for both;
     * description is the instruction the applicant reads, such as "front and back".
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('document_types', 'name')],
            'description' => ['nullable', 'string', 'max:1000'],
            'applies_to' => ['nullable', Rule::enum(ApplicantTypeEnum::class)],
            'is_required' => ['sometimes', 'boolean'],
            'has_expiry' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
