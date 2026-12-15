<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Enums\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Statamic\Entries\Entry as EntryItem;
use Statamic\Facades\Entry;
use UAMSWeb\Aether\Enums\SchemaType;

/**
 * Requires each selected entry to carry one of the given types, in `schema.type`
 * or in `schema_type.selections`, the two places the `entries_by_schema_type`
 * picker scope reads.
 *
 * A blueprint names it as `entry_schema_type_in:Person` or
 * `entry_schema_type_in:Person,Organization`. Each name also allows all its
 * schema.org descendants, so the rule's parameters stay short enough for the
 * field config the Control Panel sends in URLs.
 */
class EntrySchemaTypeIn implements ValidationRule
{
    /** The name a blueprint's `validate` list uses. */
    public const string NAME = 'entry_schema_type_in';

    /**
     * The allowed type names: the given types and their descendants.
     *
     * @var array<int, string>
     */
    private readonly array $allowedTypes;

    /**
     * @param  string  ...$rootTypes  Schema.org type names, such as `Person`.
     */
    public function __construct(string ...$rootTypes)
    {
        $allowed = [];

        foreach (array_filter($rootTypes) as $root) {
            $allowed = [...$allowed, $root, ...SchemaType::descendantsOf($root)];
        }

        $this->allowedTypes = array_unique($allowed);
    }

    /**
     * Fail on the first selected entry that is missing or of another type.
     *
     * @param  string  $attribute  The field being validated.
     * @param  mixed  $value  An entry id, or a list of them.
     * @param  Closure  $fail  Records the failure message.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (array_filter(\is_array($value) ? $value : [$value]) as $id) {
            // Only a scalar can name an entry
            $entry = \is_scalar($id) ? Entry::find($id) : null;

            if (! $entry instanceof EntryItem) {
                $fail(__('aether-enums::validation.entry_schema_type_in.not_found', ['id' => \is_scalar($id) ? $id : '']));

                return;
            }

            // `value()`, as the scope's query does, also reads what an entry inherits from its
            // origin or its collection's `inject`
            $types = $this->typesOf($entry->value('schema'), $entry->value('schema_type'));

            if (array_intersect($types, $this->allowedTypes) === []) {
                $fail(__('aether-enums::validation.entry_schema_type_in.not_allowed', [
                    'type' => implode(', ', $types),
                    'allowed' => implode(', ', $this->allowedTypes),
                ]));

                return;
            }
        }
    }

    /**
     * The type names an entry holds: the flat `schema.type`, one or several, and
     * the chained `schema_type.selections` path, which carries each ancestor.
     *
     * @param  mixed  $schema  The entry's `schema` value.
     * @param  mixed  $schemaType  The entry's `schema_type` value.
     * @return array<array-key, string>
     */
    private function typesOf(mixed $schema, mixed $schemaType): array
    {
        $type = \is_array($schema) ? ($schema['type'] ?? null) : null;
        $selections = \is_array($schemaType) ? ($schemaType['selections'] ?? null) : null;

        // Either field holds one name or a list of them; keep each name once
        return array_unique(array_filter(Arr::flatten([$type, $selections]), \is_string(...)));
    }
}
