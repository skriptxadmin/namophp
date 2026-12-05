# Seeder Manager

The `SeederManager` allows you to import database records using JSON seed files.

It supports two ways of creating seed files:

1. Exporting database tables directly from phpMyAdmin.
2. Creating JSON seed files manually.

Seed files are stored in:

```text
App/
└── Database/
    ├── SeederManager.php
    └── Seeders/
        ├── 001_kuruthi.json
        ├── 002_blood_groups.json
        └── 003_badges.json
```

## 1. Seeder Filename Convention

Every seeder filename must follow this format:

```text
001_name.json
002_name.json
003_name.json
```

The numeric prefix represents the seeder version.

- Files are processed in alphabetical order.
- Each seeder is recorded in the `migrations` table.
- Previously executed seeders are skipped.
- To execute updated seed data, create a new file with a higher version number.

For example:

```text
001_initial_data.json
002_blood_groups.json
003_badges.json
004_locations.json
```

## 2. Export JSON from phpMyAdmin

You can use phpMyAdmin to export database tables directly into JSON format.

### Steps

1. Open phpMyAdmin.
2. Select your database.
3. Select the tables you want to export, or select all tables.
4. Choose **Export**.
5. Select **Custom** export method.
6. Select the JSON format.
7. Use the JSON export plugin if available.
8. Download the exported JSON file.
9. Rename it using the seeder filename convention.

Example:

```text
kuruthi.json
```

Rename it to:

```text
001_kuruthi.json
```

Place the file inside the `Seeders` directory.

### Expected phpMyAdmin JSON Structure

phpMyAdmin JSON exports may contain header and database information along with table entries.

Example:

```json
[
    {
        "type": "header",
        "version": "5.2.3",
        "comment": "Export to JSON plugin for phpMyAdmin"
    },
    {
        "type": "database",
        "name": "kuruthi"
    },
    {
        "type": "table",
        "name": "calls",
        "database": "kuruthi",
        "data": []
    },
    {
        "type": "table",
        "name": "badges",
        "database": "kuruthi",
        "data": []
    }
]
```

The SeederManager automatically ignores entries that are not of type `table`.

Only table entries are processed.

## 3. Create JSON Seeders Manually

You can also create seed files manually without using phpMyAdmin.

The JSON file must contain an array of table objects.

Each table object must have:

| Property | Description |
|---|---|
| `type` | Must be `table` |
| `name` | Database table name |
| `database` | Database name |
| `data` | Array of records to insert or update |

Example: `001_initial_data.json`

```json
[
    {
        "type": "table",
        "name": "calls",
        "database": "kuruthi",
        "data": [
            {
                "id": 1,
                "name": "Call One",
                "status": 1
            },
            {
                "id": 2,
                "name": "Call Two",
                "status": 1
            }
        ]
    },
    {
        "type": "table",
        "name": "badges",
        "database": "kuruthi",
        "data": [
            {
                "id": 1,
                "name": "First Donor"
            },
            {
                "id": 2,
                "name": "Regular Donor"
            }
        ]
    }
]
```

You can include multiple tables in a single JSON file.

## 4. Insert and Update Behaviour

The SeederManager checks whether a record already exists using its `id`.

**If the ID exists:**
- The existing record is updated.

**If the ID does not exist:**
- A new record is inserted.

Example:

```json
{
    "id": 1,
    "name": "First Donor",
    "status": 1
}
```

If record ID `1` already exists, its values are updated. Otherwise, a new record is inserted.

**Important:** Records without an `id` are always inserted. The manager currently uses `id` as the matching key for updates.

## 5. Empty Tables

You can include tables with empty data arrays.

```json
{
    "type": "table",
    "name": "calls",
    "database": "kuruthi",
    "data": []
}
```

Empty tables are skipped without causing an error.

## 6. Execution History

The SeederManager maintains execution history in the `migrations` table.

It records:

| Column | Description |
|---|---|
| `type` | Always `seed` |
| `filename` | Seeder filename |
| `version` | Version extracted from filename |
| `executed_at` | Execution date and time |

Example:

```text
type: seed
filename: 001_initial_data.json
version: 1
executed_at: 2026-12-05 12:00:00
```

When a seeder has already been executed, it will be skipped on subsequent runs.

## 7. Running Seeders


```php

php bin/seed.php

```

Example output:

```text
calls: 2 inserted, 0 updated.
badges: 2 inserted, 0 updated.
001_initial_data.json: Completed (v1).
```

If the seeder has already been executed:

```text
001_initial_data.json: Already executed (v1).
```

## 8. Important Notes

- Use valid JSON syntax.
- Use a numeric version prefix in every filename.
- Keep seed files inside the `Seeders` directory.
- Only entries with `"type": "table"` are processed.
- Table names must match existing database tables.
- Records containing an `id` are inserted or updated based on that ID.
- Records without an `id` are inserted as new records.
- Empty data arrays are ignored.
- Do not modify an already executed seeder expecting it to run again. Create a new versioned seeder instead.

---

**SeederManager provides a simple JSON-based approach to maintaining initial and reference data across development, testing, and production environments.**