<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexInspectionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. mine lists the asking admin's own visits; from and to are
     * days where the staff are.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'inspector_id' => ['nullable', 'integer', Rule::exists('admins', 'id')],
            'mine' => ['nullable', 'boolean'],
            'reported' => ['nullable', 'boolean'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
