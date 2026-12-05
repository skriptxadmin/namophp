# Application Helpers

This document describes the reusable helper classes available under the `App\Helpers` namespace.

## Contents

1. [Database (DB)](#1-database-db)
2. [JWT Authentication](#2-jwt-authentication)
3. [Logger](#3-logger)
4. [Fast2SMS](#4-fast2sms)
5. [Mailgun](#5-mailgun)
6. [Random](#6-random)
7. [S3 Storage](#7-s3-storage)
8. [Validator](#8-validator)

---

# 1. Database (DB)

**Class:** `App\Helpers\DB`

The DB helper provides a Medoo database connection and utility methods for database operations.

### Configuration

Configure the following environment variables:

| Variable | Description | Default |
|---|---|---|
| `DB_HOST` | Database hostname | `localhost` |
| `DB_DATABASE` | Database name | Required |
| `DB_USERNAME` | Database username | — |
| `DB_PASSWORD` | Database password | — |
| `DB_CHARSET` | Connection charset | `utf8mb4` |
| `DB_COLLATION` | Database collation | `utf8mb4_unicode_ci` |
| `DB_PORT` | Database port | `3306` |
| `DB_PREFIX` | Table prefix | Empty |
| `DB_LOGGING` | Enable Medoo logging | `false` |
| `MYSQL_TIMEZONE` | MySQL session timezone | `+00:00` |

Example `.env`:

```env
DB_HOST=localhost
DB_DATABASE=my_database
DB_USERNAME=root
DB_PASSWORD=password
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
DB_PORT=3306
DB_PREFIX=
DB_LOGGING=false
MYSQL_TIMEZONE=+00:00
```

### Usage

```php
use App\Helpers\DB;

$db = new DB();

// Get a record.
$user = $db->db->get('users', '*', [
    'id' => 1
]);

// Get multiple records.
$users = $db->db->select('users', '*', [
    'status' => 1
]);

// Insert a record.
$db->db->insert('users', [
    'name' => 'John',
    'email' => 'john@example.com'
]);

// Update a record.
$db->db->update('users', [
    'name' => 'John Doe'
], [
    'id' => 1
]);

// Delete a record.
$db->db->delete('users', [
    'id' => 1
]);
```

### Available Methods

#### `get_columns(string $table): array`

Returns the table's column names prefixed with `t1.`.

```php
$columns = $db->get_columns('users');

// Example result:
// [
//     't1.id',
//     't1.name',
//     't1.email'
// ]
```

### Accessing PDO

The underlying PDO connection is available through Medoo.

```php
$pdo = $db->db->pdo;

// Execute a raw query.
$result = $pdo->query('SELECT NOW()')->fetchColumn();
```

### Notes

- Uses Medoo as its database abstraction layer.
- If `DB_DATABASE` is empty, the connection is not initialized.
- Accessing `$db->db` without a configured connection will not work.
- Table names passed to `get_columns()` are validated before execution.

---

# 2. JWT Authentication

**Class:** `App\Helpers\JWT`

The JWT helper handles token generation, decoding, request authentication, and refresh token generation.

### Configuration

```env
JWT_SECRET=your_long_random_secret_key
JWT_EXPIRATION=60
JWT_REFRESH_EXPIRATION=86400
```

| Variable | Description |
|---|---|
| `JWT_SECRET` | Secret key used to sign tokens |
| `JWT_EXPIRATION` | Access token expiry in minutes |
| `JWT_REFRESH_EXPIRATION` | Refresh token expiry in seconds |

### Usage

```php
use App\Helpers\JWT;

$jwt = new JWT();
```

### Generate an Access Token

#### `encode(array $data, ?int $time = null): string`

Generates a JWT using the supplied data.

```php
$token = $jwt->encode([
    'username' => 'john',
    'role' => 'admin'
]);
```

Custom expiration:

```php
// 30 minutes.
$token = $jwt->encode($data, 30);

// 24 hours.
$token = $jwt->encode($data, 1440);

// Token without an expiration claim.
$token = $jwt->encode($data, 0);
```

When `$time` is `null`, `JWT_EXPIRATION` is used.

### Decode a Token

#### `decode(string $token): object|string`

Decodes and verifies a JWT.

```php
$decoded = $jwt->decode($token);

if (is_string($decoded)) {
    // Token validation failed.
    echo $decoded;
} else {
    print_r($decoded->data);
}
```

Returns:

- Decoded JWT object on success.
- Error message string on failure.

### Get Decoded Data from a Request

#### `getDecoded(ServerRequestInterface $request): object|false`

Extracts the Bearer token from the Authorization header and returns its data.

```php
$data = $jwt->getDecoded($request);

if ($data === false) {
    return $this->json([
        'success' => false,
        'message' => 'Unauthorized'
    ], 401);
}

$username = $data->username;
```

Expected request header:

```http
Authorization: Bearer YOUR_JWT_TOKEN
```

### Get User ID

#### `getUid(ServerRequestInterface $request): int|string|false`

Extracts the username from the token and looks up the corresponding user ID in the `users` table.

```php
$userId = $jwt->getUid($request);

if (!is_int($userId)) {
    return $this->json([
        'success' => false,
        'message' => $userId ?: 'Unauthorized'
    ], 401);
}
```

Possible results:

| Result | Meaning |
|---|---|
| Integer | User ID |
| `false` | Missing token |
| String | Token error, unidentified user, or invalid user |

### Generate a Refresh Token

#### `refresh_token(array $data): string`

Generates a refresh token using `JWT_REFRESH_EXPIRATION`.

```php
$refreshToken = $jwt->refresh_token([
    'username' => 'john'
]);
```

### Example: Login Response

```php
$token = $jwt->encode([
    'username' => $user['username']
]);

$refreshToken = $jwt->refresh_token([
    'username' => $user['username']
]);

return $this->json([
    'success' => true,
    'token' => $token,
    'refresh_token' => $refreshToken
]);
```

### Notes

- Tokens use the HS256 signing algorithm.
- Access token expiration is configured in minutes.
- Refresh token expiration is configured in seconds.
- `encode($data, 0)` generates a token without an expiration claim.
- Never expose your JWT secret.
- Configure a strong secret in production; do not rely on the fallback secret.
- The current implementation uses the same signing key for access and refresh tokens.

---

# 3. Logger

**Class:** `App\Helpers\Logger`

The Logger helper provides categorized application logging using Monolog.

### Usage

```php
use App\Helpers\Logger;

$logger = new Logger();
```

You can also specify a channel:

```php
$logger = new Logger('api');
```

### Available Methods

#### `access(mixed $message, array $context = []): void`

Writes access logs.

```php
$logger->access('User logged in', [
    'user_id' => 10,
    'ip' => '127.0.0.1'
]);
```

#### `error(mixed $message, array $context = []): void`

Writes application error logs.

```php
$logger->error('Unable to process request', [
    'error' => 'Invalid input',
    'user_id' => 10
]);
```

#### `database(mixed $message, array $context = []): void`

Writes database-related logs.

```php
$logger->database('Database query failed', [
    'table' => 'users',
    'operation' => 'insert'
]);
```

#### `info(mixed $message, array $context = []): void`

Writes mobile debug logs.

```php
$logger->info('Mobile application debug', [
    'device' => 'Android',
    'version' => '1.0.0'
]);
```

**Note:** The current implementation writes this category at Monolog's Error level, preserving the original helper behavior.

### Logging Arrays and Objects

Messages can be strings, arrays, objects, or Stringable instances.

```php
$logger->error([
    'message' => 'Payment failed',
    'transaction_id' => 123
]);
```

### Log Directory

Logs are stored under:

```text
logger/
├── access/
│   └── 2026-12-05/
│       └── 13.log
├── error/
│   └── 2026-12-05/
│       └── 13.log
├── database/
│   └── 2026-12-05/
│       └── 13.log
└── Mobile Debug/
    └── 2026-12-05/
        └── 13.log
```

The structure is:

```text
logger/{category}/{date}/{hour}.log
```

### Log Format

```text
[05-12-2026 13:45:20] app.ERROR: Something went wrong []
```

### Notes

- Each category has its own directory.
- Logs are separated by date and hour.
- Log directories are created automatically.
- Uses Monolog's StreamHandler and FirePHPHandler.
- Ensure the application has permission to write to the `logger` directory.

---

# 4. Fast2SMS

**Class:** `App\Helpers\Fast2Sms`

The Fast2SMS helper sends OTP messages through the Fast2SMS API.

### Configuration

```env
FAST2SMS_KEY=your_fast2sms_api_key
```

### Usage

```php
use App\Helpers\Fast2Sms;

$sms = new Fast2Sms();
```

### Send OTP Using GET

#### `send(string $mobile, string|int $otp): array`

Uses the Fast2SMS `bulkV2` endpoint with the OTP route.

```php
$result = $sms->send('9876543210', 123456);

print_r($result);
```

The API response is decoded and returned as an array.

### Send OTP Using POST

#### `send_post(string $mobile, string|int $otp): bool`

Uses the Fast2SMS OTP endpoint.

```php
$success = $sms->send_post('9876543210', 123456);

if ($success) {
    echo 'OTP request submitted successfully';
}
```

The POST request sends:

```json
{
    "mobile": "9876543210",
    "otp": 123456,
    "otp_id": "ezpze..."
}
```

The `otp_id` is generated automatically.

### Notes

- Both methods require a valid Fast2SMS API key.
- The GET method returns the decoded API response.
- The POST method returns `true` after a successful HTTP request.
- Guzzle exceptions are not swallowed by the helper.
- A successful HTTP request does not necessarily guarantee SMS delivery. Check the API response or delivery status where available.

---

# 5. Mailgun

**Class:** `App\Helpers\Mailgun`

The Mailgun helper sends emails through the Mailgun API.

### Configuration

```env
MAILGUN_KEY=your_mailgun_api_key
MAILGUN_DOMAIN=mg.example.com
```

### Usage

```php
use App\Helpers\Mailgun;

$mailgun = new Mailgun();
```

### Send an Email

#### `send(array $args): SendResponse|string|false`

Sends an email through Mailgun.

Required parameters:

| Parameter | Description |
|---|---|
| `to` | Recipient email address |
| `subject` | Email subject |
| `text` or `html` | Email content |

Optional parameter:

| Parameter | Description |
|---|---|
| `from` | Sender email address |

Example:

```php
$result = $mailgun->send([
    'to' => 'user@example.com',
    'subject' => 'Welcome to our application',
    'text' => 'Thank you for registering.'
]);
```

### HTML Email

```php
$result = $mailgun->send([
    'to' => 'user@example.com',
    'subject' => 'Welcome',
    'html' => '<h1>Welcome!</h1><p>Thank you for joining us.</p>'
]);
```

### Custom Sender

```php
$result = $mailgun->send([
    'from' => 'Skriptx <hello@example.com>',
    'to' => 'user@example.com',
    'subject' => 'Account notification',
    'text' => 'Your account has been updated.'
]);
```

If `from` is omitted, the helper uses:

```text
postmaster@YOUR_MAILGUN_DOMAIN
```

### Return Values

| Result | Meaning |
|---|---|
| `SendResponse` | Mailgun API returned a successful response |
| String | Missing recipient address |
| `false` | An exception occurred |

Example:

```php
$result = $mailgun->send([
    'to' => 'user@example.com',
    'subject' => 'Test email',
    'text' => 'This is a test.'
]);

if ($result === false) {
    // Sending failed.
} elseif (is_string($result)) {
    // Missing recipient.
} else {
    // Mailgun accepted the request.
}
```

### Notes

- The Mailgun API key and domain are required.
- The default sender is `postmaster@your-domain`.
- The helper currently catches exceptions and returns `false`.
- A successful API response means Mailgun accepted the message; it does not guarantee delivery to the recipient's inbox.
- Configure the correct API endpoint for your Mailgun region (US or EU).

---

# 6. Random

**Class:** `App\Helpers\Random`

The Random helper provides methods for generating secure random strings, numeric OTPs, URL-friendly slugs, and converting between naming conventions.

### Usage

```php
use App\Helpers\Random;

$random = new Random();
```

### Generate a Random String

#### `random(string $characters, int $length = 6): string`

Generates a random string using the supplied character set.

```php
$code = $random->random('ABCDEF0123456789', 8);
```

Returns an empty string if the character set is empty or the requested length is less than 1.

### Generate an Alphanumeric String

#### `string(int $length = 6): string`

Generates a random alphanumeric string using digits, lowercase letters, and uppercase letters.

```php
$token = $random->string(16);
```

### Generate an OTP

#### `otp(int $length = 6): string`

Generates a numeric OTP. The first digit is never zero.

```php
$otp = $random->otp(6);
```

Returns an empty string if the requested length is less than 1.

### Generate a Slug

#### `slug(string $title, int $suffix_length = 6): string`

Converts a title into a lowercase, URL-friendly slug and appends a random alphanumeric suffix.

```php
$slug = $random->slug('My New Product', 5);

// Example: my-new-product-a8k2p
```

If the suffix length is less than 1, only the normalized slug is returned.

### Convert camelCase to snake_case

#### `camelToSnake(string $input): string`

```php
$name = $random->camelToSnake('userName');

// user_name
```

### Convert snake_case to camelCase

#### `snakeToCamel(string $string): string`

```php
$name = $random->snakeToCamel('user_name');

// userName
```

### Notes

- Uses PHP's `random_int()` for cryptographically secure random number generation.
- `string()` and `otp()` are suitable for generating random tokens and OTP values.
- A random slug suffix reduces collisions but does not replace a database uniqueness check.

---

# 7. S3 Storage

**Class:** `App\Helpers\S3`

The S3 helper wraps common AWS S3 operations, including uploading, downloading, deleting, listing objects, and generating object URLs.

### Configuration

Configure the following environment variables:

| Variable | Description |
|---|---|
| `S3_BUCKET` | S3 bucket name |
| `S3_REGION` | AWS region, for example `ap-south-1` |
| `S3_KEY` | AWS access key |
| `S3_SECRET` | AWS secret key |

### Usage

```php
use App\Helpers\S3;

$s3 = new S3();
```

### Upload an Object

#### `put(array $args): bool`

Uploads an object. Pass the parameters supported by the AWS SDK `putObject` operation. The helper supplies the configured bucket name.

```php
$success = $s3->put([
    'Key'         => 'uploads/photo.jpg',
    'Body'        => file_get_contents($localFile),
    'ContentType' => 'image/jpeg',
]);
```

Returns `true` when the SDK call succeeds, otherwise `false`.

### Check Whether an Object Exists

#### `doesObjectExist(string $key): bool`

```php
$exists = $s3->doesObjectExist('uploads/photo.jpg');
```

Returns `true` if the object exists. Returns `false` if it does not exist or an error occurs.

### Retrieve an Object

#### `get(array $args): string|false`

Retrieves an object and returns its body as a string.

```php
$content = $s3->get([
    'Key' => 'uploads/photo.jpg',
]);
```

Returns `false` if the request fails.

### Delete an Object

#### `delete(array $args): bool`

```php
$success = $s3->delete([
    'Key' => 'uploads/photo.jpg',
]);
```

Returns `true` when the SDK call succeeds, otherwise `false`.

### Delete a Directory / Prefix

#### `deleteDir(array $args): bool`

Deletes objects matching the supplied S3 key prefix. S3 does not have real directories; this operates on object keys sharing the prefix.

```php
$success = $s3->deleteDir([
    'Key' => 'uploads/temp/',
]);
```

Returns `true` when the SDK call succeeds, otherwise `false`.

### Get an Object URL

#### `getUrl(string $key): string|false`

Returns the URL constructed by the AWS SDK for the specified object.

```php
$url = $s3->getUrl('uploads/photo.jpg');
```

This method does not change the object's permissions or make a private object publicly accessible.

### Generate a Presigned URL

#### `getPresignedUrl(string $key, int $minutes = 5): string|false`

Generates a temporary URL for downloading an object.

```php
$url = $s3->getPresignedUrl('uploads/private.pdf', 30);
```

The URL is valid for the requested number of minutes. A value less than 1 returns `false`.

### List Objects

#### `list(): array|false`

Lists objects returned by the bucket's `listObjectsV2` request.

```php
$files = $s3->list();
```

Each returned item contains:

| Key | Description |
|---|---|
| `Key` | S3 object key |
| `Size` | Human-readable object size |
| `Date` | Last modified date in `d-m-Y` format, or `null` |
| `Url` | Object URL |

Returns an empty array when no objects are returned, or `false` if an error occurs.

**Note:** The current implementation makes one `listObjectsV2` request and does not follow continuation tokens. Buckets with more than 1,000 objects require pagination to retrieve every object.

### Convert File Size

#### `convertToReadableSize(int $size): string`

Converts a byte count into a human-readable size.

```php
$size = $s3->convertToReadableSize(1048576);

// 1.0 MB
```

### Notes

- Uses the AWS SDK for PHP.
- The configured bucket is applied internally; callers do not need to pass `Bucket`.
- `getUrl()` constructs an object URL but does not grant public access. Use a presigned URL when temporary access to a private object is needed.
- Methods that catch errors return `false`; inspect return values before using them.

---

# 8. Validator

**Class:** `App\Helpers\Validator`

The Validator helper wraps **Rakit Validation** and registers the application's custom validation rules.

### Usage

```php
use App\Helpers\Validator;

$validator = new Validator();
```

### Validate Input

#### `make(array $data, array $rules, array $messages = []): bool|array`

Validates the supplied data against the given rules.

```php
$result = $validator->make(
    $requestData,
    [
        'name'  => 'required|string',
        'email' => 'required|email',
    ],
    [
        'name:required' => 'Name is required.',
    ]
);
```

The third argument is optional and allows custom validation messages.

### Check the Result

The method returns:

- `true` when validation succeeds.
- An array of validation error messages when validation fails.

```php
if ($result !== true) {
    // Validation failed.
    return $result;
}

// Validation succeeded.
$data = $validator->validData;
```

### Validated Data

#### `validData: ?object`

After successful validation, the validated data is available as an object through the public `validData` property.

```php
$name = $validator->validData->name;
$email = $validator->validData->email;
```

Only validated data is assigned to this property.

### Registered Custom Rules

The helper registers the following custom Rakit validation rules:

| Rule | Class |
|---|---|
| `enum` | `App\Helpers\ValidatorRules\EnumRule` |
| `unique` | `App\Helpers\ValidatorRules\UniqueRule` |
| `string` | `App\Helpers\ValidatorRules\StringRule` |
| `exists` | `App\Helpers\ValidatorRules\ExistsRule` |

These rules can be used in validation rule definitions according to their respective implementations.

Example:

```php
$rules = [
    'status' => 'required|enum:Pending,Approved,Rejected',
    'email'  => 'required|unique:users,email',
];
```

The exact parameters supported by each custom rule depend on its implementation.

### Notes

- Uses Rakit Validation.
- Custom validation messages are optional.
- On success, `validData` contains the validated data cast to an object.
- If the same Validator instance is reused, a failed validation does not automatically clear `validData` from an earlier successful validation. Create a new instance per validation or clear the property when appropriate.

---

# General Guidelines

## Namespace

All helpers are available under:

```php
namespace App\Helpers;
```

Import them using:

```php
use App\Helpers\DB;
use App\Helpers\JWT;
use App\Helpers\Logger;
use App\Helpers\Fast2Sms;
use App\Helpers\Mailgun;
use App\Helpers\Random;
use App\Helpers\S3;
use App\Helpers\Validator;
```

## Environment Configuration

Keep API keys, database credentials, and secrets in environment variables.

Never commit production credentials to source control.

## Error Handling

Helpers may return different types depending on the operation.

Always check return values before using them.

For helpers that allow exceptions to propagate, use `try/catch` where appropriate.

## Dependencies

The helpers rely on the following packages:

| Package | Purpose |
|---|---|
| `catfan/medoo` | Database operations |
| `firebase/php-jwt` | JWT generation and validation |
| `monolog/monolog` | Application logging |
| `guzzlehttp/guzzle` | HTTP requests |
| `mailgun/mailgun-php` | Email delivery |
| `aws/aws-sdk-php` | AWS S3 operations |
| `rakit/validation` | Input validation |

Install dependencies through Composer:

```bash
composer require catfan/medoo firebase/php-jwt monolog/monolog guzzlehttp/guzzle mailgun/mailgun-php aws/aws-sdk-php rakit/validation
```

---

*Document maintained as part of the application developer documentation.*
