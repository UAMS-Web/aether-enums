<?php

declare(strict_types=1);

use UAMSWeb\Aether\Enums\ApStyleGregorianMonth;
use UAMSWeb\Aether\Enums\Console\GenerateCountyEnum;
use UAMSWeb\Aether\Enums\CountyInfo;
use UAMSWeb\Aether\Enums\Generation\EnumDataUtils;
use UAMSWeb\Aether\Enums\Generation\Isced\IscedAnnexLoader;
use UAMSWeb\Aether\Enums\ServiceProvider;
use UAMSWeb\Aether\Enums\ZipCode;

/**
 * The hand-written classes a site calls at runtime stay off the framework and the filesystem: the
 * hand-written enum, the attribute classes and the helper the enums read through
 * (UAMS-Web/aether-enums#136). Only the `generate:*` commands, their generators and the service
 * provider need Laravel or Statamic.
 *
 * The 19 generated enums are left out: `phpunit.xml` excludes them from coverage for their size, and
 * their generators write them from templates this rule does not see.
 *
 * The host site's `App` namespace is guarded by `NoSiteReferencesTest`, which reads strings too.
 *
 * `arch()` reads direct references only, so a class named in a string or reached through dynamic
 * dispatch is not seen. Each rule has a control below that must see a known use, so a rule whose
 * matcher matches nothing fails instead of passing.
 *
 * @command  vendor/bin/pest tests/Unit/ArchitectureTest.php
 */

/** The framework namespaces the runtime classes must not use. */
const ARCHITECTURE_FRAMEWORK = ['Illuminate', 'Statamic'];

/** The filesystem and network functions the runtime classes must not call. */
const ARCHITECTURE_IO = [
    'file_get_contents',
    'file_put_contents',
    'fopen',
    'curl_init',
    'stream_context_create',
];

/**
 * The hand-written runtime classes: every top-level class `phpunit.xml` does not exclude as
 * generated, except the service provider, plus the `Attributes` namespace and the helper the enums
 * read their attribute data through.
 *
 * @return list<string>
 */
function architectureRuntimeClasses(): array
{
    $root = dirname(__DIR__, 2);
    $phpunit = mustBeString(file_get_contents($root.'/phpunit.xml'), 'phpunit.xml');
    preg_match_all('#<file>\./src/([A-Za-z0-9]+)\.php</file>#', $phpunit, $matches);
    $generated = $matches[1];

    $classes = [];

    foreach (glob($root.'/src/*.php') ?: [] as $file) {
        $name = basename($file, '.php');

        if ($name !== 'ServiceProvider' && ! in_array($name, $generated, true)) {
            $classes[] = 'UAMSWeb\\Aether\\Enums\\'.$name;
        }
    }

    sort($classes);

    return [...$classes, 'UAMSWeb\\Aether\\Enums\\Attributes', EnumDataUtils::class];
}

it('reads the 19 generated enums from phpunit.xml and keeps the hand-written runtime classes', function (): void {
    $classes = architectureRuntimeClasses();

    expect($classes)->not->toContain(ZipCode::class)
        ->and($classes)->toContain(ApStyleGregorianMonth::class)
        ->and($classes)->toContain(CountyInfo::class)
        ->and($classes)->not->toContain(ServiceProvider::class);
});

arch('the hand-written runtime classes use no Laravel or Statamic class')
    ->expect(architectureRuntimeClasses())
    ->not->toUse(ARCHITECTURE_FRAMEWORK);

arch('the hand-written runtime classes call no filesystem or network function')
    ->expect(architectureRuntimeClasses())
    ->not->toUse(ARCHITECTURE_IO);

// Controls for the rules above: each matcher sees a known use where one exists
arch('the framework check sees a Laravel class where one is used')
    ->expect(GenerateCountyEnum::class)
    ->toUse('Illuminate');

arch('the framework check sees a Statamic class where one is used')
    ->expect(ServiceProvider::class)
    ->toUse('Statamic');

arch('the function check sees a filesystem call where one is made')
    ->expect(IscedAnnexLoader::class)
    ->toUse('file_get_contents');
