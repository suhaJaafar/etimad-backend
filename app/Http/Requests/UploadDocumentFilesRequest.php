<?php

namespace App\Http\Requests;

use App\Models\Application;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class UploadDocumentFilesRequest extends FormRequest
{
    /**
     * What a scan or a phone photo of a paper comes as. The content decides the type, not the file name.
     *
     * @var list<string>
     */
    public const TYPES = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'];

    public const MAX_SIZE = '10mb';

    public const MAX_FILES = 5;

    /**
     * Get the validation rules that apply to the request. The document must be one the application is asked for.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $type = $this->application()?->type;

        return [
            'document_type_id' => [
                'required',
                'integer',
                Rule::exists('document_types', 'id')
                    ->where('is_active', true)
                    ->when($type, fn ($rule) => $rule->where(fn ($query) => $query->whereNull('applies_to')->orWhere('applies_to', $type->value))),
            ],
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'files.*' => ['required', File::types(self::TYPES)->max(self::MAX_SIZE)],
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
            'document_type_id.exists' => __('Choose one of the documents your application is asked for.'),
            'files.max' => __('Upload at most :max files at a time.'),
        ];
    }

    /**
     * The application the files are for: the one in the URL for the staff, the applicant's own otherwise.
     */
    private function application(): ?Application
    {
        return $this->route('id') !== null
            ? Application::query()->find($this->route('id'))
            : $this->user()?->application()->first();
    }
}
