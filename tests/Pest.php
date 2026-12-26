<?php

use App\ApplicantTypeEnum;
use App\Models\Admin;
use App\Models\ApplicationDocument;
use App\Models\Governorate;
use App\Models\Role;
use App\Services\DocumentAnalysis\DocumentAnalysis;
use App\Services\DocumentAnalysis\DocumentAnalyzer;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->in('Feature');

/**
 * Start the next request without the authentication state of the previous one: the guards and the JWT the parser
 * cached. In the app every request starts this way; in a test they share the container.
 */
function forgetSession(): void
{
    app('auth')->forgetGuards();
    app('tymon.jwt')->unsetToken();
}

/**
 * An admin whose role grants the given admin permissions.
 *
 * @param  list<string>  $permissions
 */
function adminWith(array $permissions = [], bool $locked = false): Admin
{
    $role = Role::factory()->create(['is_locked' => $locked])->givePermissionTo($permissions);

    return Admin::factory()->create()->assignRole($role);
}

/**
 * The details of a company's application as its form sends them, the phone typed the local way.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function applicationDetails(array $overrides = []): array
{
    return [
        'type' => ApplicantTypeEnum::Company->value,
        'name' => 'شركة الأمين للنقل والتوصيل',
        'owner_name' => 'علي حسين كاظم',
        'phone' => '0770 123 4567',
        'governorate_id' => Governorate::factory()->create()->id,
        'address' => 'بغداد، الكرادة داخل، محلة 901',
        'landmark' => 'قرب مجمع ابن سينا',
        'latitude' => 33.3152,
        'longitude' => 44.4234,
        ...$overrides,
    ];
}

/**
 * A file as a phone or a scanner sends it. Validation goes by the content type it reports.
 */
function scan(string $name = 'page.pdf', int $kilobytes = 300, string $mimeType = 'application/pdf'): UploadedFile
{
    return UploadedFile::fake()->create($name, $kilobytes, $mimeType);
}

/**
 * Have every document checked by a model that gives this answer, throws it, or works it out from the document.
 *
 * @param  DocumentAnalysis|Throwable|Closure(ApplicationDocument): DocumentAnalysis  $answer
 */
function analyzerAnswering(DocumentAnalysis|Throwable|Closure $answer): void
{
    app()->instance(DocumentAnalyzer::class, new class($answer) implements DocumentAnalyzer
    {
        public function __construct(private DocumentAnalysis|Throwable|Closure $answer) {}

        public function analyze(ApplicationDocument $document): DocumentAnalysis
        {
            return match (true) {
                $this->answer instanceof Throwable => throw $this->answer,
                $this->answer instanceof Closure => ($this->answer)($document),
                default => $this->answer,
            };
        }
    });
}
