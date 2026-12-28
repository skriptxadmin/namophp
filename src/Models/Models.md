# NamoPHP Model

Documentation for the `App\Models\Model` base class, based on the
supplied `Model.php` implementation.

## Overview

NamoPHP's `Model` is a lightweight database model built on top of
`App\Helpers\DB`. It provides:

-   Fluent query configuration and execution.
-   Medoo-backed query operations.
-   Aggregate queries.
-   Insert, update, soft delete, and restore operations.
-   Legacy direct query methods for backward compatibility.
-   Fillable-field filtering.
-   Hidden-field sanitization.
-   Attribute casting.
-   Global scopes and soft-delete filtering.
-   Transaction callbacks.
-   UUID and slug helpers.
-   Relation result nesting.

This is a custom model layer. It should not be assumed to behave like
Eloquent or another ORM.

## Creating a model

Extend `App\Models\Model` and define the table name. Configure optional
model properties as needed.

``` php
<?php

namespace App\Models;

class BusRequest extends Model
{
    protected string $table = 'bus_requests';

    protected array $fillable = [
        'uuid',
        'bus_number',
        'bus_reg_num',
        'bus_type',
        'bus_name',
        'description',
        'requestor_mobile',
        'requestor_name',
        'status_id',
    ];

    protected array $hidden = [
        // 'internal_token',
    ];

    protected array $casts = [
        'id' => 'int',
        'status_id' => 'int',
        'verification_count' => 'int',
    ];

    protected array $globalScopes = [
        // 'tenant_id' => 1,
    ];
}
```

The base constructor initializes the database connection through `DB`
and reads `accessor_id` from `AppContext`, defaulting to `1`.

### Model properties

  -------------------------------------------------------------------------
  Property                Visibility              Purpose
  ----------------------- ----------------------- -------------------------
  `$table`                protected               Database table used by
                                                  the model.

  `$fillable`             protected               Allowed fields for
                                                  `insert()` and
                                                  `update()`.

  `$hidden`               protected               Object properties removed
                                                  by sanitization.

  `$casts`                protected               Per-column type
                                                  conversion rules.

  `$globalScopes`         protected               Conditions automatically
                                                  added by `prepareWhere()`
                                                  unless trashed mode is
                                                  enabled.

  `$relations`            public                  Public relation
                                                  metadata/storage; the
                                                  base class does not
                                                  automatically resolve
                                                  relations.

  `$accessor_id`          private                 Actor ID added to
                                                  created/updated/deleted
                                                  audit fields.
  -------------------------------------------------------------------------

If `$fillable` is empty, `filterFillable()` allows all supplied fields.
If it is non-empty, only listed fields are retained.

## Fluent query builder

Query configuration methods return the current model instance, so they
can be chained.

### `columns(mixed $columns = '*'): static`

Sets the selected columns.

``` php
$requests = (new BusRequest())
    ->columns(['id', 'bus_number', 'status_id'])
    ->all();

$numbers = (new BusRequest())
    ->columns('bus_number')
    ->all();
```

When a single string column is selected, `all()` returns a scalar array
rather than an array of row objects. If a cast exists for that column,
each scalar is cast.

### `where(array $where): static`

Adds conditions to the current query.

``` php
$request = (new BusRequest())
    ->where([
        'status_id' => 1,
        'requestor_mobile' => '9876543210',
    ])
    ->first();
```

Repeated `where()` calls are merged using `array_merge()`. If the same
key appears more than once, the later value replaces the earlier value.

### `join(array $join): static`

Adds Medoo join definitions.

``` php
$rows = (new BusRequest())
    ->join([
        '[>]bus_request_stops' => [
            'id' => 'request_id',
        ],
    ])
    ->columns([
        'bus_requests.id',
        'bus_requests.bus_number',
        'bus_request_stops.location_id',
    ])
    ->all();
```

Use the join syntax supported by the installed Medoo version. The base
model passes the join array to Medoo's `select()`, `get()`, and
aggregate methods.

### `order(mixed $order): static`

Sets the Medoo `ORDER` option.

``` php
$requests = (new BusRequest())
    ->order(['created_at' => 'DESC'])
    ->all();
```

### `limit(int|array $limit, ?int $offset = null): static`

Sets the Medoo `LIMIT` option.

``` php
$latest = (new BusRequest())
    ->order(['id' => 'DESC'])
    ->limit(20)
    ->all();

// 20 rows, starting at offset 40.
$page = (new BusRequest())
    ->limit(20, 40)
    ->all();
```

When the second argument is supplied, the implementation stores
`[offset, limit]`.

### `group(string|array $group): static`

Sets the Medoo `GROUP` option.

``` php
$counts = (new BusRequest())
    ->columns(['status_id', 'COUNT(*) AS total'])
    ->group('status_id')
    ->all();
```

### `sanitize(bool $enabled = true): static`

Enables or disables removal of hidden properties for fluent `all()` and
`first()` queries.

``` php
$requests = (new BusRequest())
    ->sanitize()
    ->all();

$request = (new BusRequest())
    ->where(['id' => 10])
    ->sanitize()
    ->first();
```

The method also supports direct object sanitization; see
[Sanitization](#sanitization).

### `trashed(bool $enabled = true): static`

Enables trashed mode for fluent `all()` and `first()` queries.

``` php
$deletedRequest = (new BusRequest())
    ->trashed()
    ->where(['id' => 10])
    ->first();
```

In the current implementation, trashed mode removes the model's
`deleted_at IS NULL` conditions and also skips `$globalScopes`. It is
therefore broader than merely including soft-deleted records.

## Executing queries

Terminal fluent query methods execute the configured query and reset the
fluent query state in a `finally` block. Configure a new query for each
execution.

### `all(): array`

Returns all matching rows.

For normal multi-column selections, each row is cast to an object and
then optionally sanitized.

``` php
$requests = (new BusRequest())
    ->columns(['id', 'bus_number', 'status_id'])
    ->where(['status_id' => 1])
    ->order(['id' => 'DESC'])
    ->limit(20)
    ->all();

foreach ($requests as $request) {
    echo $request->bus_number;
}
```

For a single selected column:

``` php
$busNumbers = (new BusRequest())
    ->columns('bus_number')
    ->where(['status_id' => 1])
    ->all();
```

### `first(): mixed`

Returns the first matching row, scalar value, or `null` when no row is
found.

``` php
$request = (new BusRequest())
    ->where(['uuid' => $uuid])
    ->first();

if ($request !== null) {
    echo $request->bus_number;
}
```

`first()` applies a one-row limit. If an offset limit was configured
with `limit($limit, $offset)`, it retains the offset and changes the row
count to one.

## Aggregates

The aggregate methods support both fluent calls and the older
direct-argument form.

### Fluent aggregate examples

``` php
$total = (new BusRequest())
    ->where(['status_id' => 1])
    ->count();

$exists = (new BusRequest())
    ->where(['uuid' => $uuid])
    ->has();

$totalStops = (new BusRequestStop())
    ->columns('id')
    ->sum();

$average = (new BusRequest())
    ->columns('verification_count')
    ->avg();

$highest = (new BusRequest())
    ->columns('verification_count')
    ->max();

$lowest = (new BusRequest())
    ->columns('verification_count')
    ->min();
```

Available fluent methods:

  Method      Return
  ----------- ---------
  `count()`   `int`
  `has()`     `bool`
  `sum()`     `mixed`
  `avg()`     `mixed`
  `max()`     `mixed`
  `min()`     `mixed`

For fluent aggregates, `columns()` selects the aggregate column. If no
usable string column is selected, the implementation falls back to
`<table>.id`.

### Legacy aggregate calls

The original direct-argument forms are retained:

``` php
$count = $model->count(
    ['status_id' => 1],
    [],
    'bus_requests.id',
    false
);

$exists = $model->has(
    ['uuid' => $uuid]
);

$total = $model->sum(
    'verification_count',
    ['status_id' => 1]
);
```

The signatures are:

``` php
count(array $where = [], array $join = [], string $column = '', bool $trashed = false): int

has(array $where = [], array $join = [], string $column = '', bool $trashed = false): bool

sum(string $column = '', array $where = [], array $join = [], bool $trashed = false): mixed

avg(string $column = '', array $where = [], array $join = [], bool $trashed = false): mixed

max(string $column = '', array $where = [], array $join = [], bool $trashed = false): mixed

min(string $column = '', array $where = [], array $join = [], bool $trashed = false): mixed
```

The aggregate implementation currently applies `where`, `join`, and
trashed/global-scope conditions. It does not apply fluent `order()`,
`limit()`, or `group()` options.

## Insert, update, delete, and restore

### `insert(array $data): int`

Filters the data through `$fillable`, adds `created_by` from the current
accessor ID, inserts the record, and returns the database insert ID.

``` php
$id = (new BusRequest())->insert([
    'uuid' => $uuid,
    'bus_number' => '120',
    'requestor_name' => 'Arun',
    'requestor_mobile' => '9876543210',
    'status_id' => 1,
]);
```

If `$fillable` is non-empty, include fields that should be inserted in
that property. The base method adds `created_by` after fillable
filtering.

### `update(array $data, array $where): bool`

Updates matching records, adds `updated_by`, and returns whether the
database reports at least one affected row.

``` php
$updated = (new BusRequest())->update(
    ['status_id' => 2],
    ['id' => $id]
);
```

The current method requires an explicit `$where` argument. It does not
use the fluent `where()` state and does not automatically call
`prepareWhere()` for global scopes or soft-delete filtering.

### `delete(?array $where = null): bool`

Performs a soft delete by setting `deleted_at` and `deleted_by`.

Legacy direct form:

``` php
$deleted = (new BusRequest())->delete([
    'id' => $id,
]);
```

Fluent form:

``` php
$deleted = (new BusRequest())
    ->where(['id' => $id])
    ->delete();
```

Fluent delete requires a non-empty `where()` condition and does not
support joins. The fluent path applies `prepareWhere()` before soft
deletion. The direct legacy path passes its supplied conditions directly
to the update operation.

### `restore(array $where): bool`

Clears `deleted_at` and `deleted_by` for matching rows.

``` php
$restored = (new BusRequest())->restore([
    'id' => $id,
]);
```

`restore()` delegates to `update()`. If the model has a non-empty
`$fillable`, ensure `deleted_at` and `deleted_by` are permitted or
adjust the implementation so restore can update these system fields.

## Legacy direct query methods

These methods remain available for backward compatibility and do not use
fluent query state.

### `get()`

``` php
$request = (new BusRequest())->get(
    where: ['id' => $id],
    select: ['id', 'bus_number'],
    sanitize: true
);
```

Signature:

``` php
get(
    array $where = [],
    mixed $select = '*',
    array $join = [],
    bool $sanitize = false,
    bool $trashed = false
): mixed
```

Returns one row/object, a scalar selected column, or `null`.

### `select()`

``` php
$requests = (new BusRequest())->select(
    where: ['status_id' => 1],
    select: ['id', 'bus_number'],
    sanitize: true
);
```

Signature:

``` php
select(
    array $where = [],
    mixed $select = '*',
    array $join = [],
    bool $sanitize = false,
    bool $trashed = false
): array
```

Returns an array of rows or scalar values for a single selected column.

### `find()`

Finds a record by its primary key (`id`).

``` php
$request = (new BusRequest())->find($id);

$sanitizedRequest = (new BusRequest())->find(
    id: $id,
    sanitize: true
);
```

Signature:

``` php
find(int $id, array $join = [], bool $sanitize = false): mixed
```

## Sanitization

The `$hidden` property defines object properties to remove from returned
objects.

``` php
protected array $hidden = [
    'password',
    'remember_token',
];
```

Direct sanitization:

``` php
$request = (object) [
    'id' => 10,
    'bus_number' => '120',
    'internal_note' => 'Do not expose',
];

$request = $model->sanitize($request);
```

The optional aliases `sanitizeRow()` and `sanitizeObject()` call the
same implementation:

``` php
$request = $model->sanitizeRow($request);
$request = $model->sanitizeObject($request);
```

Sanitization removes properties from the supplied object. It does not
modify the database record.

## Attribute casting

Define casts in the model:

``` php
protected array $casts = [
    'id' => 'int',
    'is_active' => 'bool',
    'latitude' => 'float',
    'name' => 'string',
    'metadata' => 'json',
];
```

Supported cast types:

  Cast       Behavior
  ---------- ---------------------------------------------
  `int`      Converts to integer.
  `bool`     Uses `FILTER_VALIDATE_BOOLEAN`.
  `float`    Converts to float.
  `string`   Converts to string.
  `json`     Decodes a JSON string with `json_decode()`.

`null` values remain `null`. Unknown cast types leave the value
unchanged.

Casts are applied to object rows returned by `all()`, `first()`,
`get()`, `select()`, and `find()`. A selected scalar column is cast when
a matching cast is configured.

## Global scopes and soft deletes

Set common conditions in `$globalScopes`:

``` php
protected array $globalScopes = [
    'is_active' => 1,
];
```

`prepareWhere()` merges global scopes into query conditions unless
trashed mode is enabled. It also adds `<table>.deleted_at => null` for
the base table and joined tables.

For a normal query, records with a non-null `deleted_at` are excluded.

``` php
$activeRequests = (new BusRequest())
    ->where(['status_id' => 1])
    ->all();
```

To include trashed records:

``` php
$requestsIncludingDeleted = (new BusRequest())
    ->trashed()
    ->all();
```

**Implementation detail:** In the current base class, `trashed(true)`
skips global scopes as well as soft-delete filtering. If the desired
behavior is to include deleted records while retaining tenant or other
global scopes, change `prepareWhere()` so these concerns are controlled
separately.

## Transactions

Use `action()` to execute a callback inside a PDO transaction.

``` php
$requestModel = new BusRequest();
$stopModel = new BusRequestStop();

$requestModel->action(function () use (
    $requestModel,
    $stopModel
) {
    $requestId = $requestModel->insert([
        'uuid' => $requestModel->getUuid(),
        'requestor_name' => 'Arun',
        'requestor_mobile' => '9876543210',
        'status_id' => 1,
    ]);

    $stopModel->insert([
        'request_id' => $requestId,
        'location_id' => 10,
        'day' => 1,
        'time' => '08:30:00',
    ]);
});
```

The callback receives no arguments. The method commits when the callback
completes and rolls back when a `Throwable` is raised, then rethrows the
exception.

## UUID and slug helpers

### `getUuid(): string`

Returns a UUID v4 string.

``` php
$uuid = (new BusRequest())->getUuid();
```

### `getSlug(string $str): string`

Converts a string to kebab case and checks for an existing `slug` value
in the current model's table.

``` php
$slug = (new Category())->getSlug('General Medicine');
```

If the base slug exists, numeric suffixes are tried
(`general-medicine-1`, `general-medicine-2`, and so on).

## Nesting joined relation columns

`nestRelations(object $item, array $relations): object` builds nested
objects from flat selected columns and removes the original source
columns.

``` php
$item = (object) [
    'id' => 10,
    'supplier_id' => 5,
    'supplier_name' => 'ABC Medicals',
    'supplier_mobile' => '9876543210',
];

$item = $model->nestRelations($item, [
    'supplier' => [
        'id' => 'supplier_id',
        'name' => 'supplier_name',
        'mobile' => 'supplier_mobile',
    ],
]);
```

Result shape:

``` php
(object) [
    'id' => 10,
    'supplier' => (object) [
        'id' => 5,
        'name' => 'ABC Medicals',
        'mobile' => '9876543210',
    ],
];
```

If any mapped value is `null`, the current implementation assigns `null`
to the entire nested relation. It then removes the mapped source
properties from the original object.

This method does not execute a query or automatically load
relationships. The caller must select the required joined columns first.

## Query lifecycle

The fluent state includes:

-   Selected columns.
-   Where conditions.
-   Joins.
-   Sanitization flag.
-   Trashed flag.
-   Ordering.
-   Limit and offset.
-   Grouping.

`all()`, `first()`, and fluent aggregate execution reset this state
after execution, including when an exception occurs. Fluent `delete()`
also resets state in its `finally` block.

The following methods configure state but do not execute a query:

``` php
columns()
where()
join()
order()
limit()
group()
sanitize()
trashed()
```

The following methods execute a query:

``` php
all()
first()
count()
has()
sum()
avg()
max()
min()
delete()
```

Legacy direct methods (`get()`, `select()`, `find()`, direct aggregate
calls, direct `update()`, and direct `delete($where)`) use explicit
arguments rather than the fluent state.

## Implementation notes and current limitations

These notes describe the supplied implementation and are not assumptions
about future behavior.

1.  **Update does not apply scopes automatically.**
    `update($data, $where)` sends the supplied conditions directly to
    the database. Include required tenant/status conditions yourself or
    enhance the method.
2.  **Restore and fillable fields.** `restore()` delegates to
    `update()`. A restrictive `$fillable` can filter out `deleted_at`
    and `deleted_by`.
3.  **Trashed mode bypasses global scopes.** This may be undesirable for
    tenant isolation. Consider separating soft-delete visibility from
    global-scope application.
4.  **Aggregates do not apply order, limit, or group.** The aggregate
    helper currently uses selected columns, where conditions, joins, and
    trashed mode only.
5.  **Fluent `where()` merges by key.** Repeating the same condition key
    overwrites the earlier value; it does not build an AND/OR expression
    tree.
6.  **Fluent `delete()` requires a condition.** This guard prevents
    accidental table-wide soft deletes. The legacy direct delete does
    not have the same guard.
7.  **`nestRelations()` is a flat-row transformer.** It does not provide
    automatic relationship loading, eager loading, or collection
    handling.
8.  **Audit fields are implicit.** Inserts add `created_by`; updates add
    `updated_by`; soft deletes add `deleted_by`. Ensure the relevant
    columns exist or adapt the base model for tables that do not use
    these fields.
9.  **Single-column queries return scalars.** Code using
    `columns('field')->all()` or `first()` must not expect row objects.
10. **Fluent query state belongs to the model instance.** Prefer a fresh
    model instance for independent queries, especially when building
    queries in different branches.

## Quick reference

  Task              Example
  ----------------- ------------------------------------------
  Get all rows      `$model->all()`
  Filter rows       `$model->where(['status' => 1])->all()`
  Select columns    `$model->columns(['id', 'name'])->all()`
  Get one row       `$model->where(['id' => 1])->first()`
  Sort              `$model->order(['id' => 'DESC'])->all()`
  Limit             `$model->limit(10)->all()`
  Offset            `$model->limit(10, 20)->all()`
  Group             `$model->group('status')->all()`
  Join              `$model->join($join)->all()`
  Sanitize          `$model->sanitize()->all()`
  Include trashed   `$model->trashed()->all()`
  Count             `$model->where($where)->count()`
  Existence         `$model->where($where)->has()`
  Insert            `$model->insert($data)`
  Update            `$model->update($data, $where)`
  Soft delete       `$model->where($where)->delete()`
  Restore           `$model->restore($where)`
  Transaction       `$model->action($callback)`
  Find by ID        `$model->find($id)`
  UUID              `$model->getUuid()`
  Slug              `$model->getSlug($value)`
