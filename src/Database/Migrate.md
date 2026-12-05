# Database Migrations

This project uses a lightweight migration manager built on Medoo. Migrations can be executed through the command line or browser using the same migration logic.

## 1. Running Migrations

### Command Line

Run all pending migrations:

```bash
php bin/migrate.php
```

Reset migration history and execute all migration files again:

```bash
php bin/migrate.php --force
```

### Browser

Run migrations:

```text
http://localhost:9999/database/migrate
```

Reset migration history and execute all migration files again:

```text
http://localhost:9999/database/migrate?force=1
```

**Security:** Protect the browser migration route. It can modify the database schema and should not be publicly accessible without authentication or appropriate environment restrictions.

## 2. Migration File Location

Migration files are stored in:

```text
src/Database/Tables/
```

The migration manager automatically loads PHP files matching:

```text
src/Database/Tables/*.php
```

Files are sorted alphabetically and executed in that order.

Recommended naming convention:

```text
001_users.php
002_roles.php
003_permissions.php
004_settings.php
```

Each migration file must return a PHP array.

## 3. Migration File Structure

Example: `001_users.php`

```php
<?php

return [
    'version' => 1,
    'table' => 'users',

    // Initial table definition.
    'columns' => [
        'id' => ['INT', 'NOT NULL', 'AUTO_INCREMENT', 'PRIMARY KEY'],
        'role_id' => ['INT(10)', 'NOT NULL'],
        'username' => ['VARCHAR(20)', 'NOT NULL', 'UNIQUE'],
        'email' => ['VARCHAR(60)', 'NOT NULL', 'UNIQUE'],
        'mobile' => ['VARCHAR(20)', 'NOT NULL', 'UNIQUE'],
        'password' => ['TEXT', 'NOT NULL'],
        'blocked_at' => ['DATETIME', 'NULL'],
        'last_accessed_at' => ['DATETIME', 'NULL'],
        'created_by' => ['INT', 'NULL'],
        'updated_by' => ['INT', 'NULL'],
        'deleted_by' => ['INT', 'NULL'],
        'created_at' => ['TIMESTAMP', 'DEFAULT CURRENT_TIMESTAMP'],
        'updated_at' => ['TIMESTAMP', 'DEFAULT CURRENT_TIMESTAMP', 'ON UPDATE CURRENT_TIMESTAMP'],
        'deleted_at' => ['TIMESTAMP', 'NULL'],
    ],

    // Changes to existing tables.
    'alter' => [
        'update' => [],
        'create' => [],
        'delete' => [],
    ],

    // Table indexes.
    'indexes' => [
        'KEY idx_role_id (role_id)',
    ],
];
```

## 4. Creating a Table

When the migration manager finds that a table does not exist, it creates the table using the `columns` definition.

Indexes are also created as part of the initial table creation.

Example:

```php
'columns' => [
    'id' => ['INT', 'NOT NULL', 'AUTO_INCREMENT', 'PRIMARY KEY'],
    'name' => ['VARCHAR(100)', 'NOT NULL'],
    'created_at' => ['TIMESTAMP', 'DEFAULT CURRENT_TIMESTAMP'],
],
```

## 5. Altering an Existing Table

When the table already exists, the migration manager processes the `alter` and `indexes` definitions.

Three column operations are supported.

### 5.1 Update an Existing Column

Use `update` to modify an existing column definition.

```php
'update' => [
    'username' => ['VARCHAR(50)', 'NOT NULL'],
],
```

This generates:

```sql
ALTER TABLE users MODIFY COLUMN username VARCHAR(50) NOT NULL;
```

### 5.2 Add a New Column

Use `create` to add a new column.

```php
'create' => [
    'status' => ['TINYINT', 'NOT NULL', 'DEFAULT 1'],
],
```

This generates:

```sql
ALTER TABLE users ADD COLUMN status TINYINT NOT NULL DEFAULT 1;
```

### 5.3 Delete an Existing Column

Use `delete` to remove a column.

```php
'delete' => [
    'blocked_at',
],
```

This generates:

```sql
ALTER TABLE users DROP COLUMN blocked_at;
```

### 5.4 Complete Alter Example

```php
'version' => 2,

'alter' => [
    'update' => [
        'username' => ['VARCHAR(50)', 'NOT NULL'],
    ],

    'create' => [
        'status' => ['TINYINT', 'NOT NULL', 'DEFAULT 1'],
    ],

    'delete' => [
        'blocked_at',
    ],
],
```

## 6. Adding Indexes

Declare indexes in the `indexes` array.

```php
'indexes' => [
    'KEY idx_role_id (role_id)',
    'KEY idx_status (status)',
    'UNIQUE KEY idx_email (email)',
],
```

The migration manager checks whether an index with the same name already exists before adding it.

Existing indexes are skipped.

## 7. Migration Versions and History

The migration manager maintains a `migrations` table containing:

| Column | Description |
|---|---|
| type | Migration category |
| filename | Migration filename |
| version | Last executed version |
| executed_at | Execution timestamp |

Each migration file has its own version.

Example:

```php
'version' => 1,
```

When modifying an existing migration, increment its version:

```php
'version' => 2,
```

The migration manager skips a file when its recorded version is greater than or equal to the version declared in that file.

### Important: Version Changes Rerun the Entire Alter Definition

Migration versions are tracked per filename, not per individual operation.

When a migration version increases, its complete `alter` definition is processed again.

Therefore:

- Keep update definitions valid for the current schema.
- Avoid adding an already existing column.
- Avoid deleting a column that has already been removed.
- Index additions are checked automatically, but column additions and deletions currently are not.

For reliable repeatable migrations, add column-existence checks to the manager or ensure operations are safe to execute again.

## 8. Force Option

The `--force` option resets migration history.

It drops and recreates the `migrations` table.

**It does NOT:**

- Drop application tables.
- Remove existing columns.
- Delete application data.
- Recreate the database schema from scratch.

After resetting migration history, all migration files are considered pending and will be processed again.

Use `--force` only when the existing database schema is compatible with rerunning all migration files.

It is not a database reset command.

## 9. Transactions and MySQL DDL

MySQL schema operations such as:

- CREATE TABLE
- ALTER TABLE
- DROP TABLE
- ADD COLUMN
- DROP COLUMN

can cause implicit commits.

Therefore, MySQL DDL operations cannot reliably be rolled back using ordinary database transactions.

The migration manager executes schema changes without relying on a transaction to roll them back.

If a migration fails partway through, inspect the database schema before executing it again. Some earlier operations may already have succeeded.

## 10. Recommended Workflow

1. Create a migration PHP file inside `src/Database/Tables/`.
2. Give it a sortable filename.
3. Define the table name.
4. Set the migration version.
5. Define the initial schema under `columns`.
6. Define future schema changes under `alter`.
7. Declare indexes under `indexes`.
8. Run migrations using the CLI or browser.
9. Review the migration report.
10. Verify the resulting database schema.

## 11. Best Practices

- Keep migration files in version control.
- Use sequential, sortable filenames.
- Increment the migration version when adding schema changes to an existing file.
- Avoid modifying previously executed migrations on shared or production databases.
- Create new migration files for subsequent changes whenever possible.
- Review destructive column deletions before execution.
- Back up production databases before running schema migrations.
- Protect the browser migration endpoint.
- Avoid using `--force` on production unless you understand the consequences.

---

**Migration Manager:** `App\Database\MigrationManager`

**Database Layer:** Medoo

**Supported Execution:** CLI and Browser

**Migration Format:** PHP array definitions