<?php

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Models\DocumentType;
use App\Services\DocumentAnalysis\AnalysisPrompt;
use App\Services\DocumentAnalysis\DocumentAnalysisFailed;
use App\Services\DocumentAnalysis\OllamaDocumentAnalyzer;
use App\Services\DocumentFileService;
use Database\Seeders\Demo\PlaceholderFile;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(DocumentFileService::DISK);
    config(['services.ollama.url' => 'http://ollama.test:11434/', 'services.ollama.model' => 'qwen2.5vl:7b']);
    $this->document = ApplicationDocument::factory()
        ->for(Application::factory()->office())
        ->for(DocumentType::factory()->create(['name' => 'إجازة غرفة التجارة', 'description' => 'الإجازة السنوية من الغرفة', 'has_expiry' => true]))
        ->create();
});

/**
 * Store a file as one of the document's files.
 */
function attach(ApplicationDocument $document, string $contents, string $mimeType, string $name): void
{
    $path = "applications/{$document->application_id}/{$document->id}/".Str::random(10);
    Storage::disk(DocumentFileService::DISK)->put($path, $contents);
    ApplicationDocumentFile::factory()->for($document, 'document')->create(['path' => $path, 'mime_type' => $mimeType, 'original_name' => $name]);
}

function answer(array $answer): array
{
    return ['message' => ['role' => 'assistant', 'content' => json_encode($answer)]];
}

it('asks the model about the document with its images and the answer\'s schema, and reads the answer', function () {
    attach($this->document, PlaceholderFile::card(200), 'image/png', 'front.png');
    attach($this->document, PlaceholderFile::card(120), 'image/png', 'back.png');
    Http::fake(['ollama.test:11434/api/chat' => Http::response(answer([
        'is_readable' => true,
        'is_requested_document' => true,
        'document_kind' => 'إجازة ممارسة مهنة',
        'expiry_date' => '2027-12-31',
        'person_names' => ['آزاد عمر رشيد', ''],
        'organization_names' => ['مكتب السليمانية للتوصيل السريع'],
        'fields' => [['label' => 'رقم الإجازة', 'value' => '1187'], ['label' => 'empty', 'value' => ' '], 'junk'],
        'confidence' => 1.4,
        'note' => 'الإجازة سارية.',
    ]))]);

    $analysis = app(OllamaDocumentAnalyzer::class)->analyze($this->document->load(['files', 'documentType', 'application']));

    expect($analysis->toArray())->toBe([
        'is_readable' => true,
        'is_requested_document' => true,
        'document_kind' => 'إجازة ممارسة مهنة',
        'expires_on' => '2027-12-31',
        'person_names' => ['آزاد عمر رشيد'],
        'organization_names' => ['مكتب السليمانية للتوصيل السريع'],
        'fields' => [['label' => 'رقم الإجازة', 'value' => '1187']],
        'confidence' => 1.0,
        'note' => 'الإجازة سارية.',
        'model' => 'qwen2.5vl:7b',
    ]);
    Http::assertSent(function (Request $request) {
        $question = $request['messages'][1];

        return $request['model'] === 'qwen2.5vl:7b'
            && $request['stream'] === false
            && $request['format'] === AnalysisPrompt::SCHEMA
            && $request['options'] === ['temperature' => 0]
            && $request['messages'][0] === ['role' => 'system', 'content' => AnalysisPrompt::INSTRUCTIONS]
            && str_contains($question['content'], 'Requested document: إجازة غرفة التجارة.')
            && str_contains($question['content'], 'Submitted by an office.')
            && str_contains($question['content'], 'This document expires')
            && str_contains($question['content'], 'The 2 images are its pages or sides')
            && count($question['images']) === 2
            && str_starts_with(base64_decode($question['images'][0]), "\xFF\xD8\xFF");
    });
});

it('sends the pages of a PDF as images', function () {
    attach($this->document, PlaceholderFile::page('Chamber of Commerce licence', 1, 1), 'application/pdf', 'licence.pdf');
    Http::fake(['*' => Http::response(answer(['is_readable' => true, 'is_requested_document' => true]))]);

    app(OllamaDocumentAnalyzer::class)->analyze($this->document->load(['files', 'documentType', 'application']));

    Http::assertSent(fn (Request $request) => count($request['messages'][1]['images']) === 1 && str_starts_with(base64_decode($request['messages'][1]['images'][0]), "\xFF\xD8\xFF"));
})->skip(fn () => ! extension_loaded('imagick') || ! in_array('PDF', Imagick::queryFormats(), true) || ! is_executable((string) exec('command -v gs')), 'Needs Imagick with Ghostscript.');

it('ignores a date the model made up', function (mixed $date) {
    attach($this->document, PlaceholderFile::card(10), 'image/png', 'front.png');
    Http::fake(['*' => Http::response(answer(['is_readable' => true, 'is_requested_document' => true, 'expiry_date' => $date]))]);

    expect(app(OllamaDocumentAnalyzer::class)->analyze($this->document->load(['files', 'documentType', 'application']))->expiresOn)->toBeNull();
})->with(['2027-02-30', '31/12/2027', '1448-05-12 هـ', null, 2027]);

it('fails for good when nothing can be read as an image or the answer isn\'t JSON', function (Closure $setUp, string $reason) {
    $setUp($this->document);

    expect(fn () => app(OllamaDocumentAnalyzer::class)->analyze($this->document->load(['files', 'documentType', 'application'])))
        ->toThrow(DocumentAnalysisFailed::class, $reason);
})->with([
    'a file that is not an image' => [function (ApplicationDocument $document) {
        attach($document, 'not an image at all', 'image/heic', 'IMG_0001.HEIC');
        Http::fake();
    }, 'None of the files could be read as an image.'],
    'an answer in prose' => [function (ApplicationDocument $document) {
        attach($document, PlaceholderFile::card(10), 'image/png', 'front.png');
        Http::fake(['*' => Http::response(['message' => ['content' => 'This looks like a licence.']])]);
    }, 'The model did not answer with JSON.'],
]);

it('lets the queue retry when the model is down', function () {
    attach($this->document, PlaceholderFile::card(10), 'image/png', 'front.png');
    Http::fake(['*' => Http::response('model is loading', 503)]);

    expect(fn () => app(OllamaDocumentAnalyzer::class)->analyze($this->document->load(['files', 'documentType', 'application'])))
        ->toThrow(RequestException::class);
});
