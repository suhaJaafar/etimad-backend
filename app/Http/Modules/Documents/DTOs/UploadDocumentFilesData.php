<?php

namespace App\Http\Modules\Documents\DTOs;

use Illuminate\Http\UploadedFile;

class UploadDocumentFilesData
{
    /**
     * @param  list<UploadedFile>  $files
     */
    public function __construct(
        public readonly int $documentTypeId,
        public readonly array $files,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            documentTypeId: (int) $validated['document_type_id'],
            files: array_values((array) $validated['files']),
        );
    }
}
