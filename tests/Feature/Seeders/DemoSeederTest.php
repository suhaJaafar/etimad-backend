<?php

use App\AnalysisStatusEnum;
use App\AnalysisVerdictEnum;
use App\ApplicationSourceEnum;
use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\LateReasonEnum;
use App\Models\Admin;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Models\DocumentType;
use App\Models\Governorate;
use App\Models\InspectionPhoto;
use App\Models\Role;
use App\Models\User;
use App\ProblemEnum;
use App\Services\DocumentFileService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

it('seeds the staff in their roles and the applicants, all signing in with the demo password', function () {
    Storage::fake(DocumentFileService::DISK);
    $this->seed(DatabaseSeeder::class);

    $admin = Admin::firstWhere('email', 'admin@etimad.example');
    $officer = Admin::firstWhere('email', 'officer@etimad.example');
    $inspector = Admin::firstWhere('email', 'inspector@etimad.example');
    $approver = Admin::firstWhere('email', 'approver@etimad.example');

    expect($admin->isOwner())->toBeTrue()
        ->and($officer->can('applications.review'))->toBeTrue()
        ->and($officer->can('applications.delete'))->toBeFalse()
        ->and($inspector->can('inspections.report'))->toBeTrue()
        ->and($inspector->can('inspections.schedule'))->toBeFalse()
        ->and($approver->can('applications.decide'))->toBeTrue()
        ->and($approver->can('applications.review'))->toBeFalse()
        ->and(Hash::check(DemoSeeder::PASSWORD, User::firstWhere('email', 'company@etimad.example')->password))->toBeTrue()
        ->and(User::firstWhere('email', 'new@etimad.example')->application)->toBeNull();
});

it('covers every application status and source, and every document status', function () {
    Storage::fake(DocumentFileService::DISK);
    $this->seed(DatabaseSeeder::class);

    expect(Application::distinct()->orderBy('status')->pluck('status')->all())->toBe(array_column(ApplicationStatusEnum::cases(), 'value'))
        ->and(Application::distinct()->orderBy('source')->pluck('source')->all())->toBe(array_column(ApplicationSourceEnum::cases(), 'value'))
        ->and(ApplicationDocument::distinct()->orderBy('status')->pluck('status')->all())->toBe(array_column(DocumentStatusEnum::cases(), 'value'));
});

it('gives every application the status its documents give it, and stores every file it lists', function () {
    Storage::fake(DocumentFileService::DISK);
    $this->seed(DatabaseSeeder::class);

    Application::with('documents')->get()->reject(fn (Application $application) => (int) $application->status === ApplicationStatusEnum::Draft->value)
        ->each(fn (Application $application) => ApplicationStatusEnum::from($application->status)->followsDocuments()
            ? expect($application->checklist()->status()->value)->toBe((int) $application->status)
            : expect($application->checklist()->isComplete())->toBeTrue());

    ApplicationDocumentFile::all()->each(fn (ApplicationDocumentFile $file) => Storage::disk(DocumentFileService::DISK)->assertExists($file->path));
    InspectionPhoto::all()->each(fn (InspectionPhoto $photo) => Storage::disk(DocumentFileService::DISK)->assertExists($photo->path));
});

it('shows each application late or with a problem exactly when the list filters find it', function () {
    Storage::fake(DocumentFileService::DISK);
    $this->seed(DatabaseSeeder::class);

    $applications = Application::with(['documents', 'inspection'])->orderBy('id')->get();

    foreach (LateReasonEnum::cases() as $reason) {
        expect(Application::late($reason)->orderBy('id')->pluck('id')->all())
            ->toBe($applications->filter(fn (Application $application) => in_array($reason, $application->lateReasons(), true))->pluck('id')->values()->all());
    }

    foreach (ProblemEnum::cases() as $problem) {
        expect(Application::withProblem($problem)->orderBy('id')->pluck('id')->all())
            ->toBe($applications->filter(fn (Application $application) => in_array($problem, $application->problems(), true))->pluck('id')->values()->all());
    }

    expect(Application::late()->count())->toBeGreaterThan(0)
        ->and(Application::withProblem()->count())->toBeGreaterThan(0);
});

it('checks every upload with the fake model as it happens, without queueing anything', function () {
    Storage::fake(DocumentFileService::DISK);
    config(['queue.default' => 'database']);
    $this->seed(DatabaseSeeder::class);

    $flagged = ApplicationDocument::where('analysis_verdict', AnalysisVerdictEnum::Unreadable)->sole();

    expect(ApplicationDocument::distinct()->pluck('analysis_status')->all())->toBe([AnalysisStatusEnum::Done->value])
        ->and($flagged->documentType->name)->toBe('عقد الإيجار')
        ->and(Date::parse($flagged->analyzed_at)->toDateTimeString())->toBe($flagged->files()->sole()->created_at->toDateTimeString())
        ->and(DatabaseNotification::firstWhere('type', 'document_flagged')->created_at->toDateTimeString())->toBe(Date::parse($flagged->analyzed_at)->toDateTimeString())
        ->and(ApplicationDocument::whereNotNull('reviewed_at')->whereColumn('analyzed_at', '>', 'reviewed_at')->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(config('queue.default'))->toBe('database');
});

it('clears the files that applications dropped by a previous migrate:fresh left behind', function () {
    Storage::fake(DocumentFileService::DISK);
    Storage::disk(DocumentFileService::DISK)->put('applications/999/1/orphan.pdf', '%PDF-1.4');

    $this->seed(DatabaseSeeder::class);

    Storage::disk(DocumentFileService::DISK)->assertMissing('applications/999/1/orphan.pdf');
});

it('leaves the applicants the notifications their applications would have sent', function () {
    Storage::fake(DocumentFileService::DISK);
    $this->seed(DatabaseSeeder::class);

    expect(DatabaseNotification::distinct()->orderBy('type')->pluck('type')->all())->toBe(['application_approved', 'application_completed', 'application_rejected', 'document_expired', 'document_flagged', 'document_rejected', 'inspection_scheduled'])
        ->and(User::firstWhere('email', 'company@etimad.example')->notifications()->sole()->data['body'])->toBe('عقد الإيجار was rejected: Another reason. عقد الإيجار غير مختوم من مكتب الدلالية.');
});

it('does not add anything when seeded again', function () {
    Storage::fake(DocumentFileService::DISK);
    $this->seed(DatabaseSeeder::class);
    $counts = [Application::count(), ApplicationDocument::count(), User::count(), Admin::count(), Role::count(), DocumentType::count()];

    $this->seed(DatabaseSeeder::class);

    expect([Application::count(), ApplicationDocument::count(), User::count(), Admin::count(), Role::count(), DocumentType::count()])->toBe($counts);
});

it('seeds only the reference data in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(Application::count())->toBe(0)
        ->and(Admin::count())->toBe(0)
        ->and(User::count())->toBe(0)
        ->and(Permission::count())->toBe(collect(PermissionSeeder::MODULES)->flatten()->count())
        ->and(Role::orderBy('name')->pluck('name')->all())->toBe(['Approver', 'Field Inspector', 'Registration Officer', 'Super Admin'])
        ->and(Governorate::count())->toBe(19)
        ->and(DocumentType::orderBy('sort_order')->pluck('name')->all())->toBe(array_column(DocumentTypeSeeder::TYPES, 0));
});
