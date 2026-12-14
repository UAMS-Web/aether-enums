An entries field should offer, and accept, only entries of a given schema.org type.

The add-on registers a query scope and a validation rule for this. Both read the entry's schema type and both include the type's schema.org descendants.

## Filter the picker

Name a scope alias in the field's `query_scopes`. The alias is `entries_by_schema_type_` followed by the type name in snake case:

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

The rule reads each selected entry's `schema.type` only. Unlike the scope, it does not read `schema_type.selections`, so an entry typed only through the chained field is offered by the picker and refused on save. An entry of another type, or with no `schema.type`, fails with a message naming the type found and the types allowed. An id that names no entry fails with a message naming the id.

## The alias cache

The list of aliases is cached. `generate:schema-type-enum` warms it unless the host binds its own `AliasCacheWarmer` (see [Warming a host cache](Warming-a-host-cache.md)), and `php artisan scope-alias-cache clear|warm|refresh` manages it by hand.

## Alongside a host's own copies

A host that defines a scope or a rule with the same handle keeps working, because its own registration wins.

## Reference

- [Reference](Reference.md): everything the add-on registers.
