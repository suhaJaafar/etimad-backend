<?php

use App\Support\NameMatch;

it('finds the applicant\'s name however the document writes it', function (string $read, bool $matches) {
    expect(NameMatch::any([$read], ['علي حسين كاظم', 'شركة الأمين للنقل والتوصيل']))->toBe($matches);
})->with([
    'with the grandfather\'s name' => ['علي حسين كاظم جاسم', true],
    'with other hamzas and "limited"' => ['شركة الامين للنقل والتوصيل المحدودة', true],
    'another person' => ['علي حسين جبار', false],
    'too short to mean anything' => ['علي', false],
]);

it('has nothing to say when no name was read', function () {
    expect(NameMatch::any([], ['علي حسين كاظم']))->toBeNull();
});
