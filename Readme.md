# 🧩 NAMO PHP — Lightweight PHP Framework

**NAMO PHP** is a lightweight PHP framework built on [Slim 4](https://www.slimframework.com/), designed to provide a clean and practical foundation for building web applications and REST APIs.

It brings together essential backend tools such as Medoo, Rakit Validation, JWT authentication, middleware, logging, and Smarty templates. It also includes an esbuild-powered frontend workflow for managing application assets and third-party libraries.

NAMO PHP focuses on simplicity, reusable components, and a straightforward development workflow without unnecessary framework complexity.

---

## ✨ Features

- 🚀 **Slim 4** — Lightweight routing and HTTP request handling.
- 🗄️ **Medoo** — Simple and efficient database operations.
- 🔐 **JWT Authentication** — Token-based authentication for API endpoints.
- 🧰 **Rakit Validation** — Request and input validation.
- ⚙️ **Middleware Support** — Authentication and request-processing middleware.
- 📝 **Application Logging** — Logging and debugging with Monolog.
- 🎨 **Smarty Templates** — Server-side template rendering.
- 📦 **Frontend Library Bundling** — Centralized third-party library configuration.
- ⚡ **esbuild** — JavaScript and SCSS bundling with development watch mode.
- 📚 **Examples and Documentation** — Sample implementations and reference documentation.

---

## 🚀 Getting Started

### Prerequisites

Make sure the following tools are installed:

- PHP and Composer
- Node.js and npm
- Git
- A supported database, such as MySQL, if required by your application

### 1. Clone the repository

```bash
git clone https://github.com/skriptxadmin/namophp.git

cd namophp
```

### 2. Install PHP dependencies

```bash
composer install
```

This installs the PHP dependencies defined in `composer.json`.

### 3. Install JavaScript dependencies

```bash
npm install
```

This installs the frontend tools and libraries defined in `package.json`.

### 4. Configure the environment

Copy the example environment file:

```bash
cp .env.example .env
```

Update `.env` with your application configuration, including database credentials, application settings, and JWT secrets where applicable.

Example:

```dotenv
APP_ENV=local
```

Keep production secrets out of version control.

### 5. Build frontend libraries

Build the configured third-party libraries:

```bash
npm run esbuild:libs
```

The library configuration is maintained in `esbuild-libs-conf.js`. Generated library assets are placed in `public/libs/`.

### 6. Start frontend development mode

```bash
npm run dev
```

This starts the application asset builder in watch mode. Changes to JavaScript and SCSS files are automatically rebuilt.

### 7. Build frontend assets for production

```bash
npm run build
```

This generates optimized application JavaScript and CSS assets.

### 8. Start the PHP development server

```bash
npm run serve
```

Or run it directly:

```bash
php -S localhost:9999 -t public
```

Open the application at:

http://localhost:9999

The built-in PHP server is intended for local development and testing, not production hosting.

---

## 📁 Project Structure

The project follows a simple and organized directory structure:

```text
NAMO PHP/
│
├── public/                 # Public entry point and generated assets
│
├── src/
│   ├── Constants/          # Application constants
│   ├── Controllers/        # Application controllers
│   ├── Database/           # Migration and seeder managers
│   ├── Helpers/            # Reusable helper classes
│   ├── Middlewares/        # Request middleware
│   ├── Models/             # Application models
│   ├── Routes/             # Web and API routes
│   ├── Scripts/            # Application JavaScript
│   ├── Styles/             # Application SCSS
│   └── Views/              # Smarty templates
│
├── SampleCodes/            # Useful sample implementations
│
├── esbuild-app.js          # Application asset builder
├── esbuild-libs.js         # Third-party library builder
├── esbuild-libs-conf.js    # Third-party library configuration
│
├── composer.json
├── package.json
└── .env
```

Some directories contain additional documentation and examples:

| File | Description |
|---|---|
| `src/Models/Models.md` | Model-related documentation |
| `src/Helpers/Helpers.md` | Available helpers and usage |
| `Application Specific Javascript.md` | Application JavaScript build workflow |
| `Frontend Libraries.md` | Third-party frontend library configuration |
| `src/Database/MigrationManager.php` | Database migration manager |
| `src/Database/SeederManager.php` | Database seeder manager |

Example middleware implementations are also available:

- `src/Middlewares/ExampleBeforeMiddleware.php`
- `src/Middlewares/ExampleAfterMiddleware.php`

---

## 🧭 Routing

NAMO PHP uses Slim 4 routing. Routes can be registered individually or grouped with middleware.

### Dynamic routes

```php
$group->get(
    '/{slug}',
    [App\Controllers\Roles\IndexController::class, 'get']
)->setName('roles.get');
```

### Accessing route parameters

Slim passes route parameters through the `$args` array.

```php
public function get(
    Request $request,
    Response $response,
    array $args
): Response {

    $slug = $args['slug'];

    $row = $this->db->get(
        'roles',
        '*',
        ['slug' => $slug]
    );

    return $this->json($row);
}
```

Refer to the route and controller examples in `SampleCodes/` for additional patterns.

---

## 🌐 Application Context (AppContext)

NAMO PHP provides an `AppContext` helper to store and retrieve shared values throughout the current PHP request.

It is useful for passing request-specific information, such as the authenticated user ID (`accessor_id`), from middleware to controllers, models, and other helpers without passing it through multiple constructors.

### Setting a value

Set the value in middleware after identifying the authenticated user:

```php
use App\Helpers\AppContext;

AppContext::set('accessor_id', (int) $user['id']);
```

You can also initialize a default value in `public/index.php`:

```php
AppContext::set('accessor_id', 1);
```

### Retrieving a value

Retrieve the stored value from anywhere in the application:

```php
$accessorId = AppContext::get('accessor_id', 1);
```

The second argument is the default value returned when the key has not been set.

### Using it in Models

For example, a model can automatically identify who performed a deletion:

```php
use App\Helpers\AppContext;

class Model extends DB
{
    private int $accessor_id;

    public function __construct()
    {
        parent::__construct();

        $this->accessor_id = (int) AppContext::get('accessor_id', 1);
    }

    public function delete(array $where): mixed
    {
        return $this->update([
            'deleted_at' => Carbon::now()->toDateTimeString(),
            'deleted_by' => $this->accessor_id,
        ], $where);
    }
}
```

### Available methods

| Method | Description |
|---|---|
| `AppContext::set($key, $value)` | Store a value |
| `AppContext::get($key, $default)` | Retrieve a value with an optional default |

**Note:** AppContext uses static storage and is intended for request-scoped data in traditional PHP request lifecycles. Set shared values early in the request, before creating components that depend on them. For long-running application servers, reset the context between requests.



## 🧰 Request Validation

NAMO PHP integrates [Rakit Validation](https://github.com/rakit/validation) through its validator helper.

### Example: Validate a PIN

```php
$validator = new \App\Helpers\Validator();

$data = $request->getParsedBody();

$rules = [
    'pin' => 'required|min:6|max:6|regex:/^[1-9][0-9]*$/',
];

$validationResult = $validator->make(
    $data,
    $rules
);

if ($validationResult !== true) {
    return $this->json([
        'errors' => $validationResult
    ], 422);
}

$validData = $validator->validData;
```

The example validates a six-digit PIN that cannot begin with zero.

Use `$validData` to work with validated input rather than directly trusting the original request data.

---

## 🔐 Accessing the Authenticated User

When authentication middleware attaches the user ID to the request, retrieve it in your controller using:

```php
$user_id = $request->getAttribute('user_id');
```

Refer to the authentication and middleware examples in `SampleCodes/` for the complete workflow.

---

## 🗄️ Database Operations with Medoo

NAMO PHP uses [Medoo](https://medoo.in/) for database operations.

### Select records

```php
// Select all columns
$rows = $this->db->select('table-name', '*');

// Select specific columns
$rows = $this->db->select(
    'table-name',
    ['id', 'name']
);

// Select a single column
$rows = $this->db->select('table-name', 'id');

// Select with a condition
$rows = $this->db->select(
    'table-name',
    'id',
    ['id' => 3]
);
```

### Retrieve a single record or value

```php
$row = $this->db->get(
    'table-name',
    'id',
    ['id' => 3]
);
```

### Insert, update, and delete

```php
// Insert a record
$result = $this->db->insert(
    'table-name',
    $data
);

// Update matching records
$result = $this->db->update(
    'table-name',
    $data,
    $where
);

// Delete matching records
$result = $this->db->delete(
    'table-name',
    $where
);
```

Replace the table name, data, and conditions with the appropriate values for your application.

For model-related conventions, refer to `src/Models/Models.md`.

---
## 🗃️ Database Migrations and Seeders

NAMO PHP includes database migration and seeder managers to simplify database schema management and initial data population.

Located under:

```text
src/Database/
├── MigrationManager.php
├── SeederManager.php
├── Tables/
│   ├── users.php
│   └── ...
└── Seeders/
    ├── roles.php
    └── ...
```
---
### Database Migrations

Migrations are defined as PHP files inside `src/Database/Tables/`.

Each migration specifies a table name, version, columns, and optional indexes or schema alterations.

**Example migration:**

```php
<?php

return [
    'version' => 1,
    'table' => 'roles',

    'columns' => [
        'slug' => ['VARCHAR(50)', 'NOT NULL', 'UNIQUE'],
        'name' => ['VARCHAR(100)', 'NOT NULL'],
        'description' => ['VARCHAR(255)', 'NULL'],
        'status' => ['TINYINT', 'NOT NULL', 'DEFAULT 1'],
    ],
];
```

#### Default Columns

NAMO PHP automatically adds the following columns when creating a new table:

| Column | Definition | Purpose |
|---|---|---|
| `id` | INT, AUTO_INCREMENT, PRIMARY KEY | Primary key |
| `created_by` | INT, NULL | User who created the record |
| `updated_by` | INT, NULL | User who last updated the record |
| `deleted_by` | INT, NULL | User who deleted the record |
| `created_at` | TIMESTAMP | Record creation time |
| `updated_at` | TIMESTAMP | Last modification time |
| `deleted_at` | TIMESTAMP, NULL | Soft-delete timestamp |

The `id` column is automatically placed first, followed by your defined columns. Audit columns are appended at the end.

You do not need to specify these columns in every migration.

**Important:** Soft deletes are enabled by default. Tables created through the migration manager include `deleted_at` and `deleted_by`, allowing models to implement soft deletion.

You can explicitly define any default column in your migration to override its default definition.

#### Altering Existing Tables

Use the `alter` configuration to update, create, or delete columns in an existing table.

```php
return [
    'version' => 2,
    'table' => 'roles',

    'alter' => [
        'create' => [
            'color' => ['VARCHAR(20)', 'NULL'],
        ],

        'update' => [
            'name' => ['VARCHAR(150)', 'NOT NULL'],
        ],

        'delete' => [
            'description',
        ],
    ],
];
```

Default columns are automatically added only when creating new tables. Existing tables must be updated explicitly through `alter.create`.

#### Running Migrations

The migration manager maintains migration history and executes pending migrations based on their versions.

Use the configured migration route to run migrations.

A force reset is also supported through the `force` parameter. **Use this carefully:** the current reset implementation drops all database tables before rebuilding migration history.

### Database Seeders

Seeders are used to populate tables with initial, default, or sample data.

Keep seeder implementations inside:

```text
src/Database/Seeders/
```

Use the `SeederManager.php` to execute your seeders according to its implementation.

Refer to the migration and seeder examples in `SampleCodes/` for additional usage patterns.

**Recommendation:** Use migrations for database structure changes and seeders for inserting initial or sample records. Keep schema changes versioned and avoid using force reset on production databases.


---
## 🎨 Frontend Asset Management

NAMO PHP uses [esbuild](https://esbuild.github.io/) to bundle application JavaScript, SCSS, and third-party frontend libraries.

There are two separate build workflows.

### 1. Third-party frontend libraries

Configure the libraries in:

```text
esbuild-libs-conf.js
```

Build them using:

```bash
npm run esbuild:libs
```

Generated files are placed in:

```text
public/libs/
```

Refer to `Frontend Libraries.md` for configuration and usage details.

### 2. Application-specific JavaScript and SCSS

Application JavaScript is maintained inside:

```text
src/Scripts/
```

The build system discovers JavaScript entry points and generates bundles under:

```text
public/scripts/
```

For example:

```text
src/Scripts/
├── index.js
├── dashboard/
│   └── index.js
└── users/
    └── index.js
```

Generates:

```text
public/scripts/
├── index.js
├── dashboard.js
└── users.js
```

When a directory contains an `index.js`, its contents are bundled into a single output file. If a directory does not contain an `index.js`, its individual JavaScript files are built separately.

SCSS is maintained inside:

```text
src/Styles/
```

The main stylesheet is:

```text
src/Styles/app.scss
```

It is compiled into:

```text
public/styles/app.css
```

Start watch mode during development:

```bash
npm run dev
```

Build optimized assets for production:

```bash
npm run build
```

Refer to `Application Specific Javascript.md` for more details.

### Loading assets in Smarty

Use the configured Smarty helpers to include generated assets:

```smarty
{css file="styles/app.css"}
{js file="scripts/dashboard.js"}
```

Make sure the referenced files exist in the public assets directory and that the helper configuration matches your project.

---

## 📚 Sample Codes and Documentation

The repository includes a `SampleCodes/` directory at the project root.

These examples demonstrate useful implementation patterns and can be used as a starting point when developing your application.

**Important:** Sample code is provided for reference. Review and update it according to your application's requirements before using it.

Additional documentation is available alongside the relevant source directories and at the project root.

---

## 📦 Deployment

NAMO PHP is designed to remain lightweight.

When preparing the project for deployment or distribution, you can exclude the `vendor/` directory from the ZIP package. The project ZIP without `vendor/` is less than 1 MB.

Install the PHP dependencies on the target environment using Composer:

```bash
composer install --no-dev --optimize-autoloader
```

Make sure the required PHP extensions, environment configuration, database connection, and generated frontend assets are available on the server.

---

## 🧱 Built With

| Technology | Purpose |
|---|---|
| [Slim 4](https://www.slimframework.com/) | PHP routing and HTTP request handling |
| [Medoo](https://medoo.in/) | Database abstraction |
| [Rakit Validation](https://github.com/rakit/validation) | Input validation |
| [Firebase PHP-JWT](https://github.com/firebase/php-jwt) | JWT authentication |
| [Monolog](https://github.com/Seldaek/monolog) | Application logging |
| [Smarty](https://www.smarty.net/) | Template rendering |
| [Node.js](https://nodejs.org/) and npm | Frontend tooling |
| [esbuild](https://esbuild.github.io/) | Asset bundling |

---

## 🤝 Contributing

Contributions, bug reports, and suggestions are welcome.

For significant changes, please open an issue or discuss the proposed implementation before submitting a pull request.

---

## 📄 License

This project is distributed under the MIT License, subject to the terms specified in the repository's `LICENSE` file.

---

## 👤 Author

**Alaksandar Jesus Gene AMS**

Entrepreneur and Software Developer

Website: [skriptx.com](https://skriptx.com)

GitHub: [skriptxadmin](https://github.com/skriptxadmin)

---

**NAMO PHP — A practical, lightweight foundation for building PHP applications and APIs.**