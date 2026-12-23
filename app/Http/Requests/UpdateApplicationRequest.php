<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasApplicationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationRequest extends FormRequest
{
    use HasApplicationRules;

    /**
     * Get the validation rules that apply to the request. user_id links an applicant account (or unlinks with null),
     * for example when someone who applied in person signs up to follow their application.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->applicationRules('sometimes'),
            'user_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('applications', 'user_id')->ignore($this->route('id'))],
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
            ...$this->applicationMessages(),
            'user_id.unique' => __('This applicant already has an application.'),
        ];
    }
}
