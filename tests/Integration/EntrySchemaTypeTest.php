<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Statamic\Entries\Entry as EntryItem;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Scope;
use Statamic\Facades\Stache;
use Statamic\Fields\Blueprint as BlueprintItem;
use Statamic\Fields\Fields;
use Statamic\Fields\Validator as FieldsValidator;
use Statamic\Stache\Query\EntryQueryBuilder;
use Statamic\Stache\Stores\Store;
use UAMSWeb\Aether\Enums\Cache\SchemaTypeAliasCacheWarmer;
use UAMSWeb\Aether\Enums\Generation\Schema\AliasCacheWarmer;
use UAMSWeb\Aether\Enums\Rules\EntrySchemaTypeIn;
use UAMSWeb\Aether\Enums\Scopes\EntriesBySchemaType;
use UAMSWeb\Aether\Enums\ServiceProvider;

/**
 * The `entries_by_schema_type` scope, the `entry_schema_type_in` rule and the scope's alias
 * cache, on a host that has this add-on and no site code (UAMS-Web/aether-enums#164).
 *
 * @command  vendor/bin/pest tests/Integration/EntrySchemaTypeTest.php
 */
beforeEach(function (): void {
    // Keep this test's content in a directory of its own
    $this->content = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aether-enums-content-'.Str::random(12);
    foreach (['collections', 'entries'] as $name) {
        schemaTypeNarrow(Stache::store($name), Store::class)->directory($this->content.'/collections');
    }
    Collection::make('places')->save();

    foreach ([
        'person' => ['schema' => ['type' => 'Person']],
        'patient' => ['schema' => ['type' => ['Patient']]],
        'organization' => ['schema' => ['type' => 'Organization']],
        'chained' => ['schema_type' => ['selections' => ['Thing', 'Person', 'Patient']]],
        'untyped' => [],
    ] as $id => $data) {
        $entry = schemaTypeNarrow(Entry::make(), EntryItem::class);
        $entry->collection('places');
        $entry->id($id);
        $entry->slug($id);
        $entry->data($data);
        $entry->save();
    }
});

afterEach(function (): void {
    File::deleteDirectory($this->content);
});

/**
 * Narrow a value a Statamic facade returns untyped, failing when it is something else.
 *
 * @template TValue of object
 *
 * @param  class-string<TValue>  $class
 * @return TValue
 */
function schemaTypeNarrow(mixed $value, string $class): object
{
    return $value instanceof $class ? $value : throw new RuntimeException('Expected '.$class.', got '.get_debug_type($value));
}

/**
 * The query over the fixture entries.
 */
function schemaTypeQuery(): EntryQueryBuilder
{
    $query = schemaTypeNarrow(Entry::query(), EntryQueryBuilder::class);
    $query->where('collection', 'places');

    return $query;
}

/**
 * The ids a picker lists when its field names the given scope handles.
 *
 * @param  list<string>  $handles
 * @return list<string>
 */
function schemaTypePickerIds(array $handles): array
{
    $query = schemaTypeQuery();

    foreach ($handles as $handle) {
        schemaTypeNarrow(Scope::find($handle), EntriesBySchemaType::class)->apply($query, ['queryScopes' => $handles]);
    }

    $ids = [];
    foreach (schemaTypeNarrow($query->get(), Illuminate\Support\Collection::class)->all() as $entry) {
        $ids[] = mustBeString(schemaTypeNarrow($entry, EntryItem::class)->id(), 'an entry id');
    }
    sort($ids);

    return $ids;
}

/**
 * The messages saving the given selection fails with, under `entry_schema_type_in`.
 *
 * @return list<string>
 */
function schemaTypeSaveErrors(string $rule, mixed $selection): array
{
    $blueprint = schemaTypeNarrow(Blueprint::makeFromFields(['location' => ['type' => 'entries', 'validate' => [$rule]]]), BlueprintItem::class);
    $fields = schemaTypeNarrow($blueprint->fields(), Fields::class)->addValues(['location' => $selection]);
    $messages = [];

    try {
        schemaTypeNarrow(schemaTypeNarrow($fields, Fields::class)->validator(), FieldsValidator::class)->validate();
    } catch (ValidationException $validationException) {
        foreach ($validationException->errors() as $errors) {
            foreach (mustBeArray($errors, 'a field error list') as $error) {
                $messages[] = mustBeString($error, 'a message');
            }
        }
    }

    return $messages;
}

it('lists only the entries of the named type and its descendants', function (): void {
    expect(schemaTypePickerIds(['entries_by_schema_type_person']))->toBe(['chained', 'patient', 'person'])
        ->and(schemaTypePickerIds(['entries_by_schema_type_patient']))->toBe(['chained', 'patient'])
        ->and(schemaTypePickerIds(['entries_by_schema_type_organization']))->toBe(['organization']);
});

it('lists the entries of every type named by several handles', function (): void {
    expect(schemaTypePickerIds(['entries_by_schema_type_patient', 'entries_by_schema_type_organization']))
        ->toBe(['chained', 'organization', 'patient']);
});

it('leaves the picker unfiltered for Thing and for a handle naming no type', function (): void {
    $all = ['chained', 'organization', 'patient', 'person', 'untyped'];
    $query = schemaTypeQuery();
    $scope = app(EntriesBySchemaType::class);

    expect(schemaTypePickerIds(['entries_by_schema_type_thing']))->toBe($all);

    foreach ([['entries_by_schema_type_nothing', 7], []] as $handles) {
        $scope->apply($query, ['queryScopes' => $handles]);
    }
    $scope->apply($query, []);

    expect($query->get())->toHaveCount(5);
});

it('leaves anything but a Statamic query alone', function (): void {
    app(EntriesBySchemaType::class)->apply(null, ['queryScopes' => ['entries_by_schema_type_person']]);
})->throwsNoExceptions();

it('registers the scope under a snake case alias for every schema type', function (): void {
    expect(Scope::find('entries_by_schema_type_administrative_area'))->toBeInstanceOf(EntriesBySchemaType::class)
        ->and(EntriesBySchemaType::aliases())->toHaveCount(count(EntriesBySchemaType::typeNames()))
        ->toContain('entries_by_schema_type_person');
});

it('saves an entry of an allowed type or a descendant of one', function (mixed $selection): void {
    expect(schemaTypeSaveErrors('entry_schema_type_in:Person', $selection))->toBe([]);
})->with([
    'the type itself' => [['person']],
    'a descendant' => [['patient']],
    'nothing selected' => [[]],
]);

it('accepts a single id that is not in a list', function (): void {
    // The entries fieldtype always sends a list, so this calls the rule directly
    expect(schemaTypeRuleErrors(['Person'], 'person'))->toBe([]);
});

it('allows each of several types', function (): void {
    expect(schemaTypeSaveErrors('entry_schema_type_in:Person,Organization', ['person', 'organization']))->toBe([]);
});

it('refuses an entry of another type with a readable message', function (): void {
    $errors = schemaTypeSaveErrors('entry_schema_type_in:Patient', ['patient', 'organization', 'person']);

    expect($errors)->toBe(['The selected entry has schema type "Organization". It must be one of: Patient.']);
});

it('saves an entry typed only through the chained field, as the picker offers it', function (string $rule): void {
    expect(schemaTypeSaveErrors($rule, ['chained']))->toBe([]);
})->with([
    'its own type' => ['entry_schema_type_in:Patient'],
    'an ancestor' => ['entry_schema_type_in:Person'],
]);

it('refuses a chained entry of another type, naming the types it holds', function (): void {
    expect(schemaTypeRuleErrors(['Organization'], 'chained'))
        ->toBe(['The selected entry has schema type "Thing, Person, Patient". It must be one of: Organization.']);
});

it('names a type both fields hold once', function (): void {
    $entry = schemaTypeNarrow(Entry::make(), EntryItem::class);
    $entry->collection('places');
    $entry->id('both');
    $entry->slug('both');
    $entry->data(['schema' => ['type' => 'Organization'], 'schema_type' => ['selections' => ['Organization']]]);
    $entry->save();

    expect(schemaTypeRuleErrors(['Patient'], 'both'))
        ->toBe(['The selected entry has schema type "Organization". It must be one of: Patient.']);
});

it('reads a type an entry inherits from its collection, as the picker does', function (): void {
    $places = schemaTypeNarrow(Collection::findByHandle('places'), Statamic\Entries\Collection::class);
    $places->cascade(['schema' => ['type' => 'Person']]);
    $places->save();

    expect(schemaTypePickerIds(['entries_by_schema_type_person']))->toContain('untyped')
        ->and(schemaTypeSaveErrors('entry_schema_type_in:Person', ['untyped']))->toBe([]);
});

it('refuses an entry with no schema type', function (): void {
    expect(schemaTypeSaveErrors('entry_schema_type_in:Patient', ['untyped']))
        ->toBe(['The selected entry has schema type "". It must be one of: Patient.']);
});

it('refuses an id that names no entry', function (): void {
    expect(schemaTypeSaveErrors('entry_schema_type_in:Person', ['gone']))
        ->toBe(['The selected entry (gone) could not be found.']);
});

it('refuses a selection that is not an id', function (): void {
    $messages = [];

    new EntrySchemaTypeIn('Person')->validate('location', [['nested']], function (string $message) use (&$messages): void {
        $messages[] = $message;
    });

    expect($messages)->toBe(['The selected entry () could not be found.']);
});

/**
 * The messages the rule fails with when called directly, outside a field's own rules.
 *
 * @param  list<string>  $types
 * @return list<string>
 */
function schemaTypeRuleErrors(array $types, mixed $value): array
{
    $messages = [];

    new EntrySchemaTypeIn(...$types)->validate('location', $value, function (string $message) use (&$messages): void {
        $messages[] = $message;
    });

    return $messages;
}

it('checks a single id that is not in a list', function (): void {
    expect(schemaTypeRuleErrors(['Patient'], 'organization'))
        ->toBe(['The selected entry has schema type "Organization". It must be one of: Patient.']);
});

it('passes over an empty selection', function (mixed $value): void {
    expect(schemaTypeRuleErrors(['Patient'], $value))->toBe([]);
})->with([
    'null' => [null],
    'an empty string' => [''],
    'a list holding nothing' => [[null, '']],
]);

it('names each allowed type once and ignores an empty one', function (): void {
    expect(schemaTypeRuleErrors(['', 'Patient', 'Patient'], 'organization'))
        ->toBe(['The selected entry has schema type "Organization". It must be one of: Patient.']);
});

it('reads only the type names from a stored list', function (): void {
    $entry = schemaTypeNarrow(Entry::make(), EntryItem::class);
    $entry->collection('places');
    $entry->id('mixed');
    $entry->slug('mixed');
    $entry->data(['schema' => ['type' => [7, 'Organization']]]);
    $entry->save();

    expect(schemaTypeRuleErrors(['Patient'], 'mixed'))
        ->toBe(['The selected entry has schema type "Organization". It must be one of: Patient.']);
});

it('leaves a handle a host scope already holds', function (): void {
    $host = new class extends Statamic\Query\Scopes\Scope
    {
        /** @var string */
        protected static $handle = 'entries_by_schema_type';

        /**
         * @return list<string>
         */
        public static function aliases(): array
        {
            return ['entries_by_schema_type_person'];
        }

        /**
         * @param  mixed  $query
         * @param  array<string, mixed>  $values
         */
        public function apply($query, $values): void {}
    };
    $extensions = schemaTypeNarrow(app('statamic.extensions'), Illuminate\Support\Collection::class);
    $extensions[Statamic\Query\Scopes\Scope::class] = collect();
    $host::register();

    EntriesBySchemaType::register();

    expect(Scope::find('entries_by_schema_type'))->toBeInstanceOf($host::class)
        ->and(Scope::find('entries_by_schema_type_person'))->toBeInstanceOf($host::class)
        ->and(Scope::find('entries_by_schema_type_patient'))->toBeInstanceOf(EntriesBySchemaType::class);
});

it('registers the handle and its aliases when no scope is registered yet', function (): void {
    $extensions = schemaTypeNarrow(app('statamic.extensions'), Illuminate\Support\Collection::class);
    $extensions->forget(Statamic\Query\Scopes\Scope::class);

    EntriesBySchemaType::register();

    expect(Scope::find('entries_by_schema_type'))->toBeInstanceOf(EntriesBySchemaType::class)
        ->and(Scope::find('entries_by_schema_type_patient'))->toBeInstanceOf(EntriesBySchemaType::class);
});

it('keys the alias list by the types it holds', function (): void {
    expect(EntriesBySchemaType::cacheKey(['Person']))->toStartWith('aether_enums_schema_type_aliases_')
        ->not->toBe(EntriesBySchemaType::cacheKey(['Person', 'Patient']));
});

it('binds its warmer only when the host binds none', function (): void {
    expect(app(AliasCacheWarmer::class))->toBeInstanceOf(SchemaTypeAliasCacheWarmer::class);

    $host = new class implements AliasCacheWarmer
    {
        public function warm(array $typeNames): void {}
    };
    app()->instance(AliasCacheWarmer::class, $host);
    new ServiceProvider(app())->register();

    expect(app(AliasCacheWarmer::class))->toBe($host);
});

it('warms the alias list with the generated type names', function (): void {
    new SchemaTypeAliasCacheWarmer()->warm(['AdministrativeArea', 'Person']);

    expect(Cache::get(EntriesBySchemaType::cacheKey(['AdministrativeArea', 'Person'])))
        ->toBe(['entries_by_schema_type_administrative_area', 'entries_by_schema_type_person']);
});

it('builds the alias list when the cache cannot be reached', function (): void {
    Cache::shouldReceive('rememberForever')->once()->andThrow(new RuntimeException('down'));

    expect(EntriesBySchemaType::aliases())->toContain('entries_by_schema_type_person');
});

it('clears, warms and refreshes the alias cache', function (): void {
    $key = EntriesBySchemaType::cacheKey(EntriesBySchemaType::typeNames());
    Cache::forever($key, ['stale']);

    pendingArtisan($this, 'scope-alias-cache', ['action' => 'clear'])
        ->expectsOutputToContain('Scope alias cache cleared successfully.')
        ->doesntExpectOutputToContain('warmed')
        ->assertSuccessful();
    expect(Cache::has($key))->toBeFalse();

    pendingArtisan($this, 'scope-alias-cache', ['action' => 'warm'])
        ->doesntExpectOutputToContain('cleared')
        ->expectsOutputToContain(sprintf('(%d types)', count(EntriesBySchemaType::typeNames())))
        ->assertSuccessful();
    expect(Cache::get($key))->toContain('entries_by_schema_type_person');

    Cache::forever($key, ['stale']);
    pendingArtisan($this, 'scope-alias-cache', ['action' => 'refresh'])
        ->expectsOutputToContain('Scope alias cache cleared successfully.')
        ->expectsOutputToContain('Scope alias cache warmed successfully')
        ->assertSuccessful();
    expect(Cache::get($key))->not->toContain('stale');
});

it('refuses an unknown cache action', function (): void {
    pendingArtisan($this, 'scope-alias-cache', ['action' => 'flush'])
        ->expectsOutputToContain('Invalid action. Must be: clear, warm, or refresh.')
        ->assertFailed();
});
