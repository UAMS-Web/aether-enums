<?php

declare(strict_types=1);

use UAMSWeb\Aether\Enums\Generation\EnumPaths;
use UAMSWeb\Aether\Enums\Generation\GeneratorUtils;

/**
 * Unit tests for {@see GeneratorUtils::escapeSingleQuotes()}, the escaping the
 * state and International Code Designator generators use for single-quoted
 * literals (#717).
 *
 * @command  vendor/bin/pest tests/Unit/Generation/GeneratorUtilsTest.php
 */
it('escapes a value so the single-quoted literal evaluates back to it', function (string $value): void {
    $literal = "'".GeneratorUtils::escapeSingleQuotes($value)."'";

    // A literal that does not parse is a failure of this case, not of the run
    try {
        $evaluated = eval('return '.$literal.';');
    } catch (ParseError $parseError) {
        $evaluated = 'ParseError: '.$parseError->getMessage();
    }

    expect($evaluated)->toBe($value);
})->with([
    'empty' => [''],
    'plain' => ['Arkansas'],
    'apostrophe' => ["O'Hare"],
    'trailing backslash' => ['end\\'],
    'doubled backslash' => ['a\\\\b'],
    'backslash before apostrophe' => ['x\\\'y'],
    'lone backslash' => ['\\'],
    'escape-like sequence' => ['\\n\\t'],
]);

it('escapes backslashes before quotes, never double-escaping', function (): void {
    expect(GeneratorUtils::escapeSingleQuotes("a'b"))->toBe('a\\\'b')
        ->and(GeneratorUtils::escapeSingleQuotes('a\\b'))->toBe('a\\\\b')
        ->and(GeneratorUtils::escapeSingleQuotes('\\\''))->toBe('\\\\\\\'');
});

it('builds a timestamped path in the enum directory for a base name and timezone', function (): void {
    $path = GeneratorUtils::makeTimestampedEnumPath('Probe', 'UTC');

    expect($path)->toStartWith(EnumPaths::enumFile('Probe_generated_'))
        ->and($path)->toMatch('/Probe_generated_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.php$/');
});

it('removes each byte order mark only at the start', function (string $bom): void {
    expect(GeneratorUtils::removeBom($bom.'value'))->toBe('value')
        ->and(GeneratorUtils::removeBom('value'.$bom))->toBe('value'.$bom);
})->with([
    'UTF-8' => "\xEF\xBB\xBF",
    'UTF-16 BE' => "\xFE\xFF",
    'UTF-16 LE' => "\xFF\xFE",
    'UTF-32 BE' => "\x00\x00\xFE\xFF",
    'UTF-32 LE' => "\xFF\xFE\x00\x00",
]);

it('turns a value into upper snake case without apostrophes or edge underscores', function (): void {
    expect(GeneratorUtils::toUpperSnake("Children's  Hospital-of (Arkansas)"))->toBe('CHILDRENS_HOSPITAL_OF_ARKANSAS')
        ->and(GeneratorUtils::toUpperSnake('__lower case__'))->toBe('LOWER_CASE')
        ->and(GeneratorUtils::toUpperSnake("'"))->toBe('');
});

it('names the add-on root as the directory that holds package.json', function (): void {
    expect(EnumPaths::root())->toBe(dirname(__DIR__, 3))
        ->and(EnumPaths::root().DIRECTORY_SEPARATOR.'package.json')->toBeFile();
});

beforeEach(function (): void {
    putenv('PROBE_START='.microtime(true));
});

afterEach(function (): void {
    fwrite(STDERR, sprintf("\nTIMING GeneratorUtilsTest %.2f\n", microtime(true) - (float) getenv('PROBE_START')));
    file_put_contents(sys_get_temp_dir().'/probe-GeneratorUtilsTest.txt', sprintf("%.2f\n", microtime(true) - (float) getenv('PROBE_START')), FILE_APPEND);
});

it('probe: prints the timings', function (): void {
    expect((string) file_get_contents(sys_get_temp_dir().'/probe-GeneratorUtilsTest.txt'))->toBe('TIMING GeneratorUtilsTest');
});
