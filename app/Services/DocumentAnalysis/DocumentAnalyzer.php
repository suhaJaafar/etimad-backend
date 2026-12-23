<?php

namespace App\Services\DocumentAnalysis;

use App\Models\ApplicationDocument;

/**
 * Reads a document's files and says what they are. Bind the model's implementation (Ollama, or another provider) in
 * AppServiceProvider; FakeDocumentAnalyzer answers without one.
 */
interface DocumentAnalyzer
{
    /**
     * Check the document's files, loaded with its type and application.
     *
     * @throws DocumentAnalysisFailed when the files can't be checked, which retrying won't change
     */
    public function analyze(ApplicationDocument $document): DocumentAnalysis;
}
