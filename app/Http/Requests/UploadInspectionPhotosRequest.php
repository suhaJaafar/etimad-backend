<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class UploadInspectionPhotosRequest extends FormRequest
{
    /**
     * What a phone camera takes. The content decides the type, not the file name.
     *
     * @var list<string>
     */
    public const TYPES = ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'];

    /**
     * Get the validation rules that apply to the request. A few photos per request keep it under the upload limit; the
     * visit takes more over several requests, up to Inspection::maxPhotos().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:'.UploadDocumentFilesRequest::MAX_FILES],
            'photos.*' => ['required', File::types(self::TYPES)->max(UploadDocumentFilesRequest::MAX_SIZE)],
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
            'photos.max' => __('Upload at most :max files at a time.'),
        ];
    }
}
