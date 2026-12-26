<?php

namespace App\Http\Requests;

use App\ApplicationSourceEnum;
use App\Http\Requests\Concerns\HasApplicationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
{
    use HasApplicationRules;

    /**
     * Get the validation rules that apply to the request. The staff record an application in person (source 2) or from
     * a paper file (source 3), optionally for an applicant account that has none yet.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->applicationRules('required'),
            'source' => ['required', Rule::enum(ApplicationSourceEnum::class)->except(ApplicationSourceEnum::Portal)],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('applications', 'user_id')],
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
