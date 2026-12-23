<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasApplicationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMyApplicationRequest extends FormRequest
{
    use HasApplicationRules;

    /**
     * Get the validation rules that apply to the request. The documents are uploaded once the draft exists.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->applicationRules('required');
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
