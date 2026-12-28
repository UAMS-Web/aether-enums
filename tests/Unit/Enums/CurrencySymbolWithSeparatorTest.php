<?php

declare(strict_types=1);

use UAMSWeb\Aether\Enums\Currency;

/**
 * The side `Currency::symbol_with_separator()` puts the space on (#231): the symbol
 * joined to an amount must not touch the amount.
 *
 * No `covers()`: `src/Currency.php` is excluded from coverage in `phpunit.xml`, and
 * naming it fails every coverage and mutation run (#97).
 *
 * @command  php artisan test --compact tests/Unit/Enums/CurrencySymbolWithSeparatorTest.php
 */
it('puts the space after a symbol that is placed before the amount', function (): void {
    expect(Currency::EUR->symbol_placement())->toBe('before');
    expect(Currency::EUR->symbol_separation())->toBeTrue();
    expect(Currency::EUR->symbol_with_separator())->toBe('€ ');
    expect(Currency::EUR->symbol_with_separator().'10')->toBe('€ 10');
});

it('puts the space before a symbol that is placed after the amount', function (): void {
    expect(Currency::SEK->symbol_placement())->toBe('after');
    expect(Currency::SEK->symbol_separation())->toBeTrue();
    expect(Currency::SEK->symbol_with_separator())->toBe(' kr');
    expect('10'.Currency::SEK->symbol_with_separator())->toBe('10 kr');
});

it('returns the bare symbol for a currency with no separation, whichever side it sits on', function (): void {
    expect(Currency::USD->symbol_placement())->toBe('before');
    expect(Currency::USD->symbol_separation())->toBeFalse();
    expect(Currency::USD->symbol_with_separator())->toBe('$');

    expect(Currency::AFN->symbol_placement())->toBe('after');
    expect(Currency::AFN->symbol_separation())->toBeFalse();
    expect(Currency::AFN->symbol_with_separator())->toBe(Currency::AFN->symbol());
});
