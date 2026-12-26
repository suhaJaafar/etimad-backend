<?php

namespace App\Http\Requests;

use App\ApplicantTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexDocumentTypeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. type limits the list to what a company (1) or an office (2) is asked for.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::enum(ApplicantTypeEnum::class)],
        ];
    }
}
