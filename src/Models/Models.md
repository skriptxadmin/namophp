# Lightweight Model

The application uses a lightweight base `Model` class built on top of the existing `DB` helper and Medoo.

The purpose of this class is to provide a common interface for database operations while keeping things simple. It avoids a full ORM implementation, relationships, hydration, and unnecessary abstractions.

## 1. Model Structure

Create a model by extending the base `Model` class.

Example: `User.php`

```php
<?php

namespace App\Models;

class User extends Model
{
    protected string $table = 'users';

    protected array $hidden = [
        'password',
        'deleted_at',
        'deleted_by'
    ];
}
```

### Properties

| Property | Description |
|---|---|
| `$table` | Database table associated with the model. |
| `$hidden` | Fields to remove when sanitization is enabled. |

**Important:** Child models must preserve the declared property types of the parent model.

For example:

```php
protected string $table = 'users';

protected array $hidden = ['password'];
```

Do not override these properties without their declared types. PHP may throw a property compatibility fatal error.

## 2. Retrieving Records

### get()

Retrieves a single record matching the supplied conditions.

```php
$user = $userModel->get([
    'email' => 'user@example.com'
]);
```

Returns:
- An object when a matching record is found and the selected fields are an array or `*`.
- `null` when no record is found.
- A scalar value when a single column is selected.

Enable sanitization to remove hidden fields:

```php
$user = $userModel->get(
    where: ['id' => 1],
    sanitize: true
);
```

### select()

Retrieves multiple records.

```php
$users = $userModel->select([
    'status' => 1
]);
```

With sanitization:

```php
$users = $userModel->select(
    where: ['status' => 1],
    sanitize: true
);
```

Returns an array of objects when selecting `*` or an array of columns. When selecting a single column, the result is returned directly from Medoo.

### find()

Retrieves a record by its `id`.

```php
$user = $userModel->find(1);
```

With sanitization:

```php
$user = $userModel->find(
    id: 1,
    sanitize: true
);
```

## 3. Joins

Both `get()` and `select()` support Medoo joins.

Example:

```php
$user = $userModel->get(
    where: ['users.id' => 1],
    select: [
        'users.id',
        'users.name',
        'profiles.phone'
    ],
    join: [
        '[>]profiles' => ['id' => 'user_id']
    ]
);
```

Multiple records:

```php
$users = $userModel->select(
    where: ['users.status' => 1],
    select: [
        'users.id',
        'users.name',
        'profiles.phone'
    ],
    join: [
        '[>]profiles' => ['id' => 'user_id']
    ]
);
```

For joined queries, qualify the `id` field with the table name when necessary.

The `find()` method automatically uses `table.id` when joins are supplied.

## 4. Counting and Existence Checks

### count()

Returns the number of matching records.

```php
$total = $userModel->count([
    'status' => 1
]);
```

### has()

Checks whether at least one matching record exists.

```php
$exists = $userModel->has([
    'email' => 'user@example.com'
]);
```

Both methods exclude soft-deleted records by default.

## 5. Inserting Records

Use `insert()` to create a new record.

```php
$id = $userModel->insert([
    'name' => 'John',
    'email' => 'john@example.com'
]);
```

The method automatically adds:

```php
'created_by' => requestor_id()
```

It returns the newly inserted record ID as an integer.

## 6. Updating Records

Use `update()` to modify existing records.

```php
$affected = $userModel->update(
    ['name' => 'John Smith'],
    ['id' => 1]
);
```

The method automatically adds:

```php
'updated_by' => requestor_id()
```

It returns the number of affected rows.

## 7. Soft Deletes

The model uses soft deletion instead of permanently removing records.

### delete()

```php
$userModel->delete([
    'id' => 1
]);
```

This updates:

- `deleted_at` with the current timestamp.
- `deleted_by` with the current requestor ID.

The record remains in the database.

### restore()

Restores previously soft-deleted records.

```php
$userModel->restore([
    'id' => 1
]);
```

This sets:

```php
[
    'deleted_at' => null,
    'deleted_by' => null
]
```

## 8. Including Soft-Deleted Records

By default, all retrieval and count operations exclude soft-deleted records by adding:

```php
'deleted_at' => null
```

To include deleted records, pass `trashed: true`.

Example:

```php
$users = $userModel->select(
    where: ['status' => 1],
    trashed: true
);
```

The `trashed` parameter removes the default `deleted_at` condition, allowing both active and deleted records to be retrieved.

The same parameter is supported by:

- `count()`
- `has()`
- `get()`
- `select()`

## 9. Hidden Fields and Sanitization

Models can define fields that should be excluded from returned objects.

Example:

```php
protected array $hidden = [
    'password',
    'deleted_at',
    'deleted_by'
];
```

Sanitization is disabled by default.

Enable it by passing `sanitize: true`:

```php
$user = $userModel->find(
    id: 1,
    sanitize: true
);
```

The `sanitize()` method removes all fields declared in `$hidden`.

You can also call it directly:

```php
$user = $userModel->sanitize($user);
```

To disable sanitization explicitly:

```php
$user = $userModel->sanitize($user, false);
```

Sanitization applies to object results. Scalar column selections are returned without object sanitization.

## 10. Method Reference

| Method | Purpose |
|---|---|
| `count()` | Count matching records |
| `has()` | Check whether a record exists |
| `get()` | Retrieve one record |
| `select()` | Retrieve multiple records |
| `find()` | Retrieve a record by ID |
| `insert()` | Insert a record |
| `update()` | Update matching records |
| `delete()` | Soft-delete matching records |
| `restore()` | Restore soft-deleted records |
| `sanitize()` | Remove hidden fields |

## 11. Important Notes

- The base model extends the application's `DB` helper.
- Database operations are performed through Medoo.
- Every model must define its `$table`.
- Child models must preserve the parent properties' declared types.
- Sanitization is opt-in.
- Soft-deleted records are excluded by default from retrieval, count, and existence checks.
- `trashed: true` includes soft-deleted records.
- `insert()` and `update()` automatically populate audit fields.
- `delete()` is a soft-delete operation, not a permanent database deletion.
- The `$join` parameter follows Medoo's join syntax.
- The `sanitize` parameter is currently meaningful for object-returning `get()` and `select()` operations; `count()` and `has()` do not use it.

---

**Design principle:** Keep database access straightforward. The base Model provides only reusable CRUD operations, soft deletion, audit fields, optional sanitization, and Medoo joins without introducing a separate ORM layer.