<?php

namespace App\Services\DocumentAnalysis;

use App\Models\ApplicationDocument;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Facades\Http;

/**
 * Checks the document with a vision model running on Ollama (https://ollama.com), on our own machine, so the papers
 * never leave it: one chat request with the document's images and the answer's JSON schema.
 */
class OllamaDocumentAnalyzer implements DocumentAnalyzer
{
    public function __construct(
        private DocumentImages $images,
        #[Config('services.ollama.url')] private string $url,
        #[Config('services.ollama.model')] private string $model,
        #[Config('services.ollama.timeout')] private int $timeout,
    ) {}

    public function analyze(ApplicationDocument $document): DocumentAnalysis
    {
        $images = $this->images->of($document);

        if ($images === []) {
            throw new DocumentAnalysisFailed('None of the files could be read as an image.');
        }

        $response = Http::timeout($this->timeout)
            ->post(rtrim($this->url, '/').'/api/chat', [
                'model' => $this->model,
                'stream' => false,
                'format' => AnalysisPrompt::SCHEMA,
                'options' => ['temperature' => 0],
                'messages' => [
                    ['role' => 'system', 'content' => AnalysisPrompt::INSTRUCTIONS],
                    ['role' => 'user', 'content' => AnalysisPrompt::question($document, count($images)), 'images' => array_map('base64_encode', $images)],
                ],
            ])
            ->throw();

        $answer = json_decode((string) $response->json('message.content'), true);

        if (! is_array($answer)) {
            throw new DocumentAnalysisFailed('The model did not answer with JSON.');
        }

        return DocumentAnalysis::fromAnswer($answer, $this->model);
    }
}
