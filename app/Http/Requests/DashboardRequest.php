<?php

namespace App\Http\Requests;

use App\ApplicantTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::enum(ApplicantTypeEnum::class)],
            'governorate_id' => ['nullable', 'integer', Rule::exists('governorates', 'id')],
        ];
    }
}
