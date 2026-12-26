<?php

namespace App\Http\Requests;

use App\RejectionReasonEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RejectDocumentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The note goes to the applicant with the reason; "Other" (6)
     * needs one, since it says nothing by itself.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::enum(RejectionReasonEnum::class)],
            'note' => ['required_if:reason,'.RejectionReasonEnum::Other->value, 'nullable', 'string', 'max:500'],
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
            'note.required_if' => __('Say what is wrong with the document.'),
        ];
    }
}
