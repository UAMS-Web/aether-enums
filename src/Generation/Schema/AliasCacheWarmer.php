<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Enums\Generation\Schema;

/**
 * Warms a host's cache of entries by schema type after the schema type enum is regenerated.
 *
 * {@see SchemaTypeEnumGenerator} calls the bound implementation with the generated
 * type names. The add-on binds one that warms its schema type scope's alias list;
 * a host that keeps a cache of its own binds its implementation in its place.
 */
interface AliasCacheWarmer
{
    /**
     * Warm the cache for the generated schema type names.
     *
     * @param  list<string>  $typeNames  The schema type names in the regenerated enum.
     */
    public function warm(array $typeNames): void;
}
