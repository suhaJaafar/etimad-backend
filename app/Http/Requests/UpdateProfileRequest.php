<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasPhoneRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    use HasPhoneRules;

    /**
     * Get the validation rules that apply to the request. Email and password have their own flows.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            ...$this->phoneRules('sometimes', (string) $this->user()->id),
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->phoneMessages();
    }
}
