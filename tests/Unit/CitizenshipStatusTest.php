<?php

use App\Enums\CitizenshipStatus;

test('CitizenshipStatus enum normalizes values correctly', function (?string $input, ?string $expected) {
    expect(CitizenshipStatus::tryFromValue($input)?->value)->toBe($expected);
})->with([
    ['byBirth', 'byBirth'],
    ['BYBIRTH', 'byBirth'],
    ['bybirth', 'byBirth'],
    ['ByBirth', 'byBirth'],
    ['by birth', 'byBirth'],
    ['BY BIRTH', 'byBirth'],
    ['by_birth', 'byBirth'],
    ['BY_BIRTH', 'byBirth'],
    ['by-birth', 'byBirth'],

    ['byNaturalization', 'byNaturalization'],
    ['BYNATURALIZATION', 'byNaturalization'],
    ['bynaturalization', 'byNaturalization'],
    ['ByNaturalization', 'byNaturalization'],
    ['by naturalization', 'byNaturalization'],
    ['BY NATURALIZATION', 'byNaturalization'],
    ['by_naturalization', 'byNaturalization'],
    ['BY_NATURALIZATION', 'byNaturalization'],
    ['by-naturalization', 'byNaturalization'],

    [null, null],
    ['null', null],
    ['NULL', null],
    ['Null', null],
    ['', null],
    ['   ', null],
    ['unknown_status', null],
]);
