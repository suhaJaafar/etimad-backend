<?php

use App\Support\Phone;

it('normalizes the ways people write an Iraqi mobile number', function (string $typed) {
    expect(Phone::normalize($typed))->toBe('+9647701234567')
        ->and(Phone::isValid(Phone::normalize($typed)))->toBeTrue();
})->with(['07701234567', '0770 123 4567', '0770-123-4567', '+9647701234567', '009647701234567', '9647701234567', '+964 770 123 4567']);

it('leaves what is not an Iraqi mobile for validation to reject', function (string $typed) {
    expect(Phone::isValid(Phone::normalize($typed)))->toBeFalse();
})->with(['0770123456', '+9641234567890', '+447700900123', '07201234567', 'abc']);
