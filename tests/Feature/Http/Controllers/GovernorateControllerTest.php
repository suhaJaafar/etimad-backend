<?php

use App\Models\Admin;
use App\Models\Governorate;
use App\Models\User;
use Database\Seeders\GovernorateSeeder;

it('seeds the 19 governorates from the GeoNames snapshot, Baghdad first, and lists them to users and admins', function () {
    $this->seed(GovernorateSeeder::class);

    expect(Governorate::count())->toBe(19)
        ->and(Governorate::where('iso_code', 'IQ-BG')->first())->name_ar->toBe('بغداد')->name_en->toBe('Baghdad')->geonames_id->toBe(98180)
        ->and(Governorate::where('iso_code', 'IQ-HA')->exists())->toBeTrue();

    $this->actingAs(User::factory()->create(), 'user')->getJson('/api/user/governorates')
        ->assertOk()
        ->assertJsonCount(19, 'data')
        ->assertJsonPath('data.0.iso_code', 'IQ-BG')
        ->assertJsonPath('data.1.iso_code', 'IQ-BA')
        ->assertJsonStructure(['data' => [['id', 'iso_code', 'name_ar', 'name_en', 'latitude', 'longitude']]]);

    $this->actingAs(Admin::factory()->create(), 'admin')->getJson('/api/admin/governorates')
        ->assertOk()
        ->assertJsonCount(19, 'data');
});

it('seeds again without duplicating or losing rows', function () {
    $this->seed(GovernorateSeeder::class);
    $this->seed(GovernorateSeeder::class);

    expect(Governorate::count())->toBe(19);
});

it('requires a signed-in account', function () {
    $this->getJson('/api/user/governorates')->assertUnauthorized();
    $this->getJson('/api/admin/governorates')->assertUnauthorized();
});

it('finds a governorate by any of its spellings, its capital, or a prefix of them', function (string $typed, string $iso) {
    $this->seed(GovernorateSeeder::class);

    if ($typed !== 'سليم') {
        expect(Governorate::findByName($typed)?->iso_code)->toBe($iso);
    }

    $this->actingAs(User::factory()->create(), 'user')->getJson('/api/user/governorates?q='.urlencode($typed))
        ->assertOk()
        ->assertJsonPath('data.0.iso_code', $iso);
})->with([
    'hamza on alef' => ['أربيل', 'IQ-AR'],
    'no hamza' => ['اربيل', 'IQ-AR'],
    'geonames spelling' => ['إربل', 'IQ-AR'],
    'kurdish name' => ['هولير', 'IQ-AR'],
    'latin' => ['erbil', 'IQ-AR'],
    'latin variant' => ['Arbil', 'IQ-AR'],
    'with kind word' => ['محافظة البصرة', 'IQ-BA'],
    'capital city' => ['الحلة', 'IQ-BB'],
    'old name' => ['الديوانية', 'IQ-QA'],
    'prefix' => ['سليم', 'IQ-SU'],
]);

it('returns nothing for an unknown name', function () {
    $this->seed(GovernorateSeeder::class);

    expect(Governorate::findByName('باريس'))->toBeNull()
        ->and(Governorate::findByName(''))->toBeNull();

    $this->actingAs(User::factory()->create(), 'user')->getJson('/api/user/governorates?q=باريس')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
