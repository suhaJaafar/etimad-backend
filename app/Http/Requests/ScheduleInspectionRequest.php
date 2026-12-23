<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasInspectionVisitRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ScheduleInspectionRequest extends FormRequest
{
    use HasInspectionVisitRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->visitRules('required', 'required');
    }
}
