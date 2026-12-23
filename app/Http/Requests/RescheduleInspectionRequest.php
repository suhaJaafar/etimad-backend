<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasInspectionVisitRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RescheduleInspectionRequest extends FormRequest
{
    use HasInspectionVisitRules;

    /**
     * Get the validation rules that apply to the request: a new time, another inspector, or both.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->visitRules('sometimes', 'required_without:inspector_id');
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scheduled_at.required_without' => __('Enter a new time or choose another inspector.'),
        ];
    }
}
