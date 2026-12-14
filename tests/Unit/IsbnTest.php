<?php

use App\Support\Isbn;

test('normalizes typed isbn punctuation', function () {
    expect(Isbn::normalize('978-971-1234-56-0'))->toBe('9789711234560')
        ->and(Isbn::normalize(' 0 306 40615 2 '))->toBe('0306406152')
        ->and(Isbn::normalize(''))->toBeNull()
        ->and(Isbn::normalize(null))->toBeNull();
});

test('validates isbn 10 and isbn 13 check digits', function () {
    expect(Isbn::isValid('9789711234560'))->toBeTrue()
        ->and(Isbn::isValid('978-971-1234-56-0'))->toBeTrue()
        ->and(Isbn::isValid('0306406152'))->toBeTrue()
        ->and(Isbn::isValid('030640615X'))->toBeFalse()
        ->and(Isbn::isValid('9789711234565'))->toBeFalse()
        ->and(Isbn::isValid('97897112345'))->toBeFalse()
        ->and(Isbn::isValid(''))->toBeFalse();
});

test('converts an isbn 10 to isbn 13', function () {
    expect(Isbn::toIsbn13('0306406152'))->toBe('9780306406157')
        ->and(Isbn::toIsbn13('9789711234560'))->toBeNull();
});

test('reads the registration group of a number', function () {
    $philippine = Isbn::registration('978-971-1234-56-0');

    expect($philippine)->not->toBeNull()
        ->and($philippine['prefix'])->toBe('978')
        ->and($philippine['group'])->toBe('971')
        ->and($philippine['country'])->toBe('Philippines')
        ->and($philippine['agency'])->toBe('National Library of the Philippines');

    expect(Isbn::country('9780306406157'))->toBe('English-language group')
        ->and(Isbn::registration('not-an-isbn'))->toBeNull();
});

test('keeps legacy local catalog codes untouched when sanitizing', function () {
    expect(Isbn::sanitize('ISBN-3DTIME01'))->toBe('ISBN-3DTIME01')
        ->and(Isbn::sanitize('978-971-1234-56-0'))->toBe('9789711234560')
        ->and(Isbn::sanitize('   '))->toBeNull();
});
