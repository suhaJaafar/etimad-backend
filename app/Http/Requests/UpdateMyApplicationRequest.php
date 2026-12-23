<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasApplicationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMyApplicationRequest extends FormRequest
{
    use HasApplicationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->applicationRules('sometimes');
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->applicationMessages();
    }
}
