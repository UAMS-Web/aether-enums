<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Enums\Cache;

use UAMSWeb\Aether\Enums\Generation\Schema\AliasCacheWarmer;
use UAMSWeb\Aether\Enums\Scopes\EntriesBySchemaType;

/**
 * Warms the entries-by-schema-type alias list after `generate:schema-type-enum`.
 *
 * The add-on binds it only when the host binds no warmer of its own.
 */
final class SchemaTypeAliasCacheWarmer implements AliasCacheWarmer
{
    /**
     * Warm the scope's alias list for the generated schema type names.
     *
     * @param  list<string>  $typeNames  The schema type names in the regenerated enum.
     */
    #[\Override]
    public function warm(array $typeNames): void
    {
        EntriesBySchemaType::warmAliasesCache($typeNames);
    }
}
