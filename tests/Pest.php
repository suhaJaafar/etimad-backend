<?php

use App\Enums\ApplicantType;
use App\Models\Admin;
use App\Models\Governorate;
use App\Models\Role;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->in('Feature');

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
        'type' => ApplicantType::Company->value,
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
