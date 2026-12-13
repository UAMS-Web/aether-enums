<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Enums\Scopes;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Statamic\Query\Builder;
use Statamic\Query\Scopes\Scope;
use UAMSWeb\Aether\Enums\SchemaType;

/**
 * Entry query scope that filters entries by schema.org type.
 *
 * Each {@see SchemaType} case has its own alias, `entries_by_schema_type_<Str::snake(name)>`
 * (for example `entries_by_schema_type_person` or `entries_by_schema_type_administrative_area`),
 * which a blueprint names in an entries field's `query_scopes`.
 *
 * `apply()` constrains whichever field the queried collection stores, so the clause for the other
 * field matches nothing: a flat `schema->type`, matched against the type and its descendants, or a
 * chained `schema_type->selections` path, matched on the type itself because the path already
 * carries every ancestor.
 */
class EntriesBySchemaType extends Scope
{
    /** The start of the cache key the alias list is stored under. */
    private const string CACHE_KEY_PREFIX = 'aether_enums_schema_type_aliases_';

    /** The path a chained schema type field stores its selections at. */
    private const string SELECTIONS_PATH = 'schema_type->selections';

    /**
     * Scope handle for registration and config.
     *
     * @var string
     */
    protected static $handle = 'entries_by_schema_type';

    /**
     * Register the handle and its aliases, leaving any that are already taken.
     *
     * A host's own scope of the same handle registers first, and keeps it.
     */
    #[\Override]
    public static function register(): void
    {
        $extensions = app('statamic.extensions');
        $registered = $extensions[Scope::class] ?? null;
        $ours = array_fill_keys([static::$handle, ...static::aliases()], static::class);

        // A union keeps the class a handle already names
        $extensions[Scope::class] = ($registered instanceof Collection ? $registered : collect())->union($ours);
    }

    /**
     * The cache key for the alias list of the given types. It changes with the
     * list, so an upgrade that adds a type does not read the old list.
     *
     * @param  list<string>  $typeNames  Schema.org type names.
     */
    public static function cacheKey(array $typeNames): string
    {
        return self::CACHE_KEY_PREFIX.hash('xxh128', implode(',', $typeNames));
    }

    /**
     * One alias per schema.org type, so a type can be named in a scope handle.
     *
     * The list is cached. A cache that cannot be reached while the add-on boots
     * falls back to building the list, so it cannot stop the host from booting.
     *
     * @return list<string>
     */
    public static function aliases(): array
    {
        $typeNames = self::typeNames();

        try {
            /** @var list<string> */
            return Cache::rememberForever(self::cacheKey($typeNames), fn (): array => self::aliasesFor($typeNames));
        } catch (\Throwable) {
            return self::aliasesFor($typeNames);
        }
    }

    /**
     * Drop the cached alias list.
     */
    public static function clearAliasesCache(): void
    {
        Cache::forget(self::cacheKey(self::typeNames()));
    }

    /**
     * Store the alias list for the given type names, without loading the enum,
     * which a process that has just regenerated it still holds in its old form.
     *
     * @param  list<string>  $typeNames  Schema.org type names.
     */
    public static function warmAliasesCache(array $typeNames): void
    {
        Cache::forever(self::cacheKey($typeNames), self::aliasesFor($typeNames));
    }

    /**
     * The names of every schema.org type the enum holds.
     *
     * @return list<string>
     */
    public static function typeNames(): array
    {
        return array_column(SchemaType::cases(), 'value');
    }

    /**
     * The alias for each of the given type names.
     *
     * @param  list<string>  $typeNames  Schema.org type names.
     * @return list<string>
     */
    private static function aliasesFor(array $typeNames): array
    {
        return array_map(fn (string $name): string => static::$handle.'_'.Str::snake($name), $typeNames);
    }

    /**
     * Filter the query to entries of the types the handles name, and their descendants.
     *
     * A handle for `Thing`, the root type, leaves the query unfiltered, as does a
     * handle naming no known type.
     *
     * @param  mixed  $query  A Statamic query builder.
     * @param  array<string, mixed>  $values  The request values, with the handles under `queryScopes`.
     */
    public function apply($query, $values): void
    {
        // Leave anything but a Statamic query untouched
        if (! $query instanceof Builder) {
            return;
        }

        $types = $this->typesNamedBy(Arr::wrap($values['queryScopes'] ?? []));

        // `Thing` includes every type, and no known type leaves nothing to filter by. The type names
        // are not numeric, so a loose comparison matches the same values.
        // @pest-mutate-ignore: TrueToFalse
        if ($types === [] || \in_array('Thing', $types, true)) {
            return;
        }

        $expanded = $this->withDescendants($types);

        $query->where(function (Builder $query) use ($expanded, $types): void {
            // The flat field, stored as a string or as a list
            $query->whereIn('schema->type', $expanded);
            foreach ($expanded as $type) {
                $query->orWhereJsonContains('schema->type', $type);
            }

            // The chained field, whose path carries every ancestor
            foreach ($types as $type) {
                $query->orWhereJsonContains(self::SELECTIONS_PATH, $type);
            }
        });
    }

    /**
     * The schema.org type names the given scope handles encode.
     *
     * @param  array<array-key, mixed>  $handles
     * @return list<string>
     */
    private function typesNamedBy(array $handles): array
    {
        $byAlias = array_combine(self::aliasesFor(self::typeNames()), self::typeNames());
        $types = [];

        foreach ($handles as $handle) {
            if (\is_string($handle) && isset($byAlias[$handle])) {
                $types[] = $byAlias[$handle];
            }
        }

        return $types;
    }

    /**
     * Each type followed by its schema.org descendants.
     *
     * @param  list<string>  $types
     * @return list<string>
     */
    private function withDescendants(array $types): array
    {
        $expanded = [];

        foreach ($types as $type) {
            $expanded = [...$expanded, $type, ...SchemaType::descendantsOf($type)];
        }

        return $expanded;
    }
}
