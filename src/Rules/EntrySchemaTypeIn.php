<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Enums\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Statamic\Entries\Entry as EntryItem;
use Statamic\Facades\Entry;
use UAMSWeb\Aether\Enums\SchemaType;

/**
 * Requires each selected entry to carry a `schema.type` among the given types.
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
     * @var list<string>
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

        $this->allowedTypes = array_values(array_unique($allowed));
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

            $types = $this->typesOf($entry->get('schema'));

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
     * The type names an entry's `schema` value holds, one or several.
     *
     * @param  mixed  $schema  The entry's `schema` value.
     * @return list<string>
     */
    private function typesOf(mixed $schema): array
    {
        $type = \is_array($schema) ? ($schema['type'] ?? null) : null;

        return array_values(array_filter(\is_array($type) ? $type : [$type], \is_string(...)));
    }
}
