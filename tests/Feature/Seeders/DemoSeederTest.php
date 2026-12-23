<?php

use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\Admin;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Models\DocumentType;
use App\Models\Governorate;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentFileService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

it('seeds the staff in their roles and the applicants, all signing in with the demo password', function () {
    Storage::fake(DocumentFileService::DISK);
    $this->seed(DatabaseSeeder::class);

    $admin = Admin::firstWhere('email', 'admin@etimad.example');
    $officer = Admin::firstWhere('email', 'officer@etimad.example');

    expect($admin->isOwner())->toBeTrue()
        ->and($officer->can('applications.review'))->toBeTrue()
        ->and($officer->can('applications.delete'))->toBeFalse()
        ->and(Hash::check(DemoSeeder::PASSWORD, User::firstWhere('email', 'company@etimad.example')->password))->toBeTrue()
        ->and(User::firstWhere('email', 'new@etimad.example')->application)->toBeNull();
});

it('covers every application status and source, and every document status', function () {
    Storage::fake(DocumentFileService::DISK);
    $this->seed(DatabaseSeeder::class);

    expect(Application::distinct()->orderBy('status')->pluck('status')->all())->toBe(ApplicationStatus::cases())
        ->and(Application::distinct()->orderBy('source')->pluck('source')->all())->toBe(ApplicationSource::cases())
        ->and(ApplicationDocument::distinct()->orderBy('status')->pluck('status')->all())->toBe(DocumentStatus::cases());
});

it('gives every application the status its documents give it, and stores every file it lists', function () {
    Storage::fake(DocumentFileService::DISK);
    $this->seed(DatabaseSeeder::class);

    Application::with('documents')->get()->reject(fn (Application $application) => $application->status === ApplicationStatus::Draft)
        ->each(fn (Application $application) => expect($application->checklist()->status())->toBe($application->status));

    ApplicationDocumentFile::all()->each(fn (ApplicationDocumentFile $file) => Storage::disk(DocumentFileService::DISK)->assertExists($file->path));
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

    expect(DatabaseNotification::distinct()->orderBy('type')->pluck('type')->all())->toBe(['application_completed', 'document_expired', 'document_rejected'])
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
        ->and(Role::orderBy('name')->pluck('name')->all())->toBe(['Registration Officer', 'Super Admin'])
        ->and(Governorate::count())->toBe(19)
        ->and(DocumentType::orderBy('sort_order')->pluck('name')->all())->toBe(array_column(DocumentTypeSeeder::TYPES, 0));
});
