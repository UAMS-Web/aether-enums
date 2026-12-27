An entries field should offer, and accept, only entries of a given schema.org type.

The add-on registers a query scope and a validation rule for this. Both read the entry's schema type and both include the type's schema.org descendants.

## Filter the picker

Name a scope alias in the field's `query_scopes`. The alias is `entries_by_schema_type_` followed by the type name in snake case. Every capital letter starts a new word, so a type whose name holds several in a row is split at each one: `APIReference` is `a_p_i_reference`, and `3DModel` is `3_d_model`.

```yaml
type: entries
query_scopes:
  - entries_by_schema_type_administrative_area
```

The scope matches either a `schema.type` field (a string or a list) or a chained `schema_type.selections` path. A handle for `Thing` leaves the picker unfiltered.

## Refuse other types on save

Add the rule to the field's `validate` list, with one type or several:

```yaml
validate:
  - 'entry_schema_type_in:Person,Organization'
```

The rule reads the same two places as the scope: each selected entry's `schema.type` and `schema_type.selections`. An entry holding none of the allowed types fails with a message naming the types it holds and the types allowed. Both include a type an entry inherits from its origin entry or its collection. Two differences remain. For `Thing` the scope leaves the picker unfiltered, so it offers an entry with no type, and the rule refuses that entry. The rule also accepts some entries the picker does not list: a type with two parents, such as `LocalBusiness`, chosen through one of them passes a rule for the other. An id that names no entry fails with a message naming the id.

## The alias cache

The list of aliases is cached. `generate:schema-type-enum` warms it unless the host binds its own `AliasCacheWarmer` (see [Warming a host cache](Warming-a-host-cache.md)), and `php artisan scope-alias-cache clear|warm|refresh` manages it by hand.

## Alongside a host's own copies

A host that defines a scope or a rule with the same handle keeps working, because its own registration wins.

## Reference

- [Reference](Reference.md): everything the add-on registers.
