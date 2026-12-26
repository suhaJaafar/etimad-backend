<?php

namespace App\Http\Requests;

use App\ApplicantTypeEnum;
use App\ApplicationSourceEnum;
use App\ApplicationStatusEnum;
use App\LateReasonEnum;
use App\ProblemEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexApplicationRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. needs_review lists the submitted applications with a document
     * waiting for the staff; late and problem take one reason or "any"; from and to filter on the submission date.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(ApplicationStatusEnum::class)],
            'type' => ['nullable', Rule::enum(ApplicantTypeEnum::class)],
            'source' => ['nullable', Rule::enum(ApplicationSourceEnum::class)],
            'governorate_id' => ['nullable', 'integer', Rule::exists('governorates', 'id')],
            'needs_review' => ['nullable', 'boolean'],
            'late' => ['nullable', Rule::in(['any', ...array_column(LateReasonEnum::cases(), 'value')])],
            'problem' => ['nullable', Rule::in(['any', ...array_column(ProblemEnum::cases(), 'value')])],
            'missing_document_type_id' => ['nullable', 'integer', Rule::exists('document_types', 'id')],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['id', 'submitted_at', 'created_at', 'name'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
