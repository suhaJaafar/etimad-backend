<?php

namespace App\Services\DocumentAnalysis;

use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use Illuminate\Support\Str;

/**
 * Answers without a model, for local work, the demo data and the tests, from the names of the files: one named
 * "blurred" or "unclear" can't be read, "wrong" is not the requested document and "expired" expired yesterday.
 * Anything else is the requested document, bearing the applicant's names.
 */
class FakeDocumentAnalyzer implements DocumentAnalyzer
{
    public function analyze(ApplicationDocument $document): DocumentAnalysis
    {
        $names = Str::lower($document->files->map(fn (ApplicationDocumentFile $file) => $file->original_name)->implode(' '));
        $readable = ! Str::contains($names, ['blurred', 'unclear']);
        $requested = ! Str::contains($names, 'wrong');
        $expired = $document->documentType->has_expiry && Str::contains($names, 'expired');

        return new DocumentAnalysis(
            isReadable: $readable,
            isRequestedDocument: $requested,
            documentKind: $requested ? $document->documentType->name : 'صورة لا علاقة لها بالمستمسك',
            expiresOn: $expired ? now()->subDay()->toDateString() : null,
            personNames: [$document->application->owner_name],
            organizationNames: [$document->application->name],
            fields: [['label' => 'نوع المستمسك', 'value' => $document->documentType->name]],
            confidence: $readable && $requested ? 0.9 : 0.75,
            note: match (true) {
                ! $readable => 'الصورة غير واضحة ولا يمكن قراءة النص.',
                ! $requested => 'المرفوع ليس المستمسك المطلوب.',
                $expired => 'المستمسك منتهي الصلاحية.',
                default => null,
            },
            model: 'fake',
        );
    }
}
