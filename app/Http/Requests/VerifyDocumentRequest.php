<?php

namespace App\Http\Requests;

use App\Models\ApplicationDocument;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VerifyDocumentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. A document whose type expires needs the date it expires on,
     * read from the paper; it is valid through that day.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $document = ApplicationDocument::query()->with('documentType')->where('application_id', $this->route('id'))->find($this->route('documentId'));

        return [
            'expires_on' => [$document?->documentType->has_expiry ? 'required' : 'nullable', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'expires_on.required' => __('Enter the date this document expires on.'),
            'expires_on.after_or_equal' => __('This document has already expired. Reject it instead.'),
        ];
    }
}
