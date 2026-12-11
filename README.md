# Laravel Client API

This repository is the application backend (Backend-for-Frontend) for the
`central-auth` identity service. It owns application-specific users, roles,
permissions, and domain authorization, while `central-auth` owns credentials,
identity records, access/refresh tokens, and two-factor authentication.

Repository layout:

```text
central-auth  -> identity, credentials, tokens, 2FA
client-api    -> this Laravel BFF; local RBAC and application proxies
mobile-frontend -> Flutter application that calls client-api
```

The Flutter or browser application must call this API. It must not call
`central-auth` directly and must never contain the central-auth client secret.

## Architecture

```text
Browser / mobile application
            |
            | API requests
            v
client-api:8080
            |
            | X-Client-Id / X-Client-Secret
            | or HTTP Basic
            v
central-auth:8000/api/v1
```

For protected requests, the mobile/browser application sends:

```http
Authorization: Bearer <central-auth-access-token>
```

The BFF sends the central-auth confidential client credentials and access token
on the corresponding upstream request. The central-auth `X-Client-Secret` is
only stored in the BFF environment or secret manager.

## Protecting client API endpoints

Protected routes use the `central_auth.auth` middleware. It reads the end-user bearer
token, calls central-auth `/api/v1/auth/me`, synchronizes the central identity
into the local BFF user table, and makes the local user available through
Laravel's request user resolver.

### Creating the middleware

From the BFF project root, create the middleware class:

```powershell
php artisan make:middleware AuthenticateCentralAuth
```

The implementation should depend on `CentralAuthGateway` and the local
`UserRepository`, because it must validate the upstream token and synchronize
the returned central identity into the application database.

```php
namespace App\Http\Middleware;

use App\Services\CentralAuthGateway;
use Closure;
use Illuminate\Http\Request;
use Modules\Users\Repositories\UserRepository;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateCentralAuth
{
    public function __construct(
        private readonly CentralAuthGateway $centralAuth,
        private readonly UserRepository $users,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'message' => 'Unauthenticated.',
                'error' => 'missing_token',
            ], 401);
        }

        $identity = $this->centralAuth->user($token);
        $centralAuthUser = $identity['user'] ?? null;

        if (! $identity) {
            return response()->json([
                'message' => 'The access token is invalid or expired.',
                'error' => 'invalid_token',
            ], 401);
        }

        if (! is_array($centralAuthUser)
            || ! isset($centralAuthUser['id'], $centralAuthUser['email'])) {
            return response()->json([
                'message' => 'The authentication service returned an invalid identity.',
                'error' => 'invalid_identity',
            ], 502);
        }

        $user = $this->users->syncFromCentralAuth($centralAuthUser);

        $request->setUserResolver(fn () => $user);
        $request->attributes->set('central_auth_user', $centralAuthUser);
        $request->attributes->set('central_auth_access_token', $token);

        return $next($request);
    }
}
```

The middleware calls `/api/v1/auth/me` through `CentralAuthGateway`. The gateway
adds both confidential client credentials and the user's bearer token to the
upstream request. Central Auth remains the source of token validity and identity
data; the BFF local user record remains the source of local roles and
permissions.

Use a repository method to synchronize the identity:

```php
$user = User::query()->firstOrCreate(
    ['central_auth_id' => (string) $centralAuthUser['id']],
    [
        'email' => strtolower($centralAuthUser['email']),
        'first_name' => $centralAuthUser['first_name'] ?? null,
        'middle_name' => $centralAuthUser['middle_name'] ?? null,
        'last_name' => $centralAuthUser['last_name'] ?? null,
        'status' => $centralAuthUser['status'] ?? 'active',
    ],
);

$user->forceFill([
    'email' => strtolower($centralAuthUser['email']),
    'first_name' => $centralAuthUser['first_name'] ?? $user->first_name,
    'middle_name' => $centralAuthUser['middle_name'] ?? $user->middle_name,
    'last_name' => $centralAuthUser['last_name'] ?? $user->last_name,
    'status' => $centralAuthUser['status'] ?? $user->status,
])->save();

if (! $user->roles()->exists()) {
    $user->assignRole('member');
}

if (($centralAuthUser['is_admin'] ?? false) === true) {
    $user->syncRoles(['super-admin']);
}
```

The actual implementation is in
`Modules/Users/app/Repositories/UserRepository.php`. It also updates the local
identity fields on every authenticated request and transactionally assigns the
first `member` role. When Central Auth identifies the user as the administrator
of that tenant (the client owner created through the Central Auth portal), the
middleware replaces the local role set with `super-admin`. Run the access-control
seeder before the first protected request so that role already exists:

```powershell
php artisan db:seed --class=AccessControlSeeder
```

### Registering the middleware

The middleware is registered as `central_auth.auth` in `bootstrap/app.php`.
Add or confirm this alias:

```php
use App\Http\Middleware\AuthenticateCentralAuth;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(SecurityHeaders::class);
    $middleware->alias([
        'central_auth.auth' => AuthenticateCentralAuth::class,
        'permission' => PermissionMiddleware::class,
    ]);
})
```

Clear cached configuration after middleware or environment changes:

```powershell
php artisan optimize:clear
php artisan route:clear
```

Protect every route in a module with:

```php
Route::middleware(['central_auth.auth', 'throttle:central_auth-api'])
    ->prefix('v1/examples')
    ->group(function () {
        Route::get('/', [ExampleController::class, 'index']);
        Route::post('/', [ExampleController::class, 'store']);
    });
```

Or protect only one route:

```php
Route::get('/v1/account', [AccountController::class, 'show'])
    ->middleware('central_auth.auth');
```

The client must send:

```http
Authorization: Bearer <central-auth-access-token>
```

In a protected controller, access the synchronized local user with:

```php
public function show(Request $request): JsonResponse
{
    $user = $request->user();
    $centralUser = $request->attributes->get('central_auth_user');

    return response()->json([
        'user' => $user,
        'central_user' => $centralUser,
    ]);
}
```

Authentication and application authorization are separate:

- `central_auth.auth` verifies that the access token is valid.
- Spatie `permission` middleware verifies local RBAC roles and permissions.

Example route with both checks:

```php
Route::get('/v1/projects', [ProjectController::class, 'index'])
    ->middleware(['central_auth.auth', 'permission:projects.view,api']);
```

The request flow is:

```text
Browser / mobile app
  Authorization: Bearer <access-token>
          |
          v
client-api central_auth.auth middleware
          |
          | GET /api/v1/auth/me
          | X-Client-Id
          | X-Client-Secret
          v
central-auth
```

Middleware responses:

| Result | HTTP status | Error |
|---|---:|---|
| Bearer token missing | `401` | `missing_token` |
| Token invalid or expired | `401` | `invalid_token` |
| central-auth unavailable | `502` | `central_auth_unavailable` |
| Authenticated but permission denied | `403` | Permission middleware response |

On a `401`, the client should call `/api/v1/auth/token/refresh` with the
refresh token. If refresh fails, it should clear both stored tokens and require
a new login. A `403` means the identity is valid, but the local application
permissions do not allow the operation.

## Requirements

- Windows + Laragon, or another PHP environment
- PHP 8.2+
- Composer
- MySQL/PostgreSQL for production
- SQLite for local development (requires the PHP SQLite extension)
- Node.js/npm only when rebuilding assets
- A running `central-auth` instance

Check tools:

```powershell
php --version
composer --version
```

## Local setup

### 1. Start central-auth

Use the `C:\laragon\www\central-auth` repository for the full identity-service
setup.

At minimum, initialize it and start it on port 8000:

```powershell
cd C:\laragon\www\central-auth
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan identity:bootstrap-dashboard `
  --email="admin@example.com" `
  --password="ReplaceWithStrongPassword123!"
php artisan serve --host=127.0.0.1 --port=8000
```

Keep the resulting dashboard and administrator credentials only on the server.

### 2. Register this BFF with central-auth

This project is a confidential
`trusted_first_party` client. Register it once:

```powershell
$body = @{
  name = "Client API"
  slug = "client-api"
  contact_name = "Platform Owner"
  contact_email = "owner@example.test"
  client_type = "confidential"
  integration_model = "trusted_first_party"
  redirect_uris = @()
  allowed_origins = @("http://localhost:3000")
} | ConvertTo-Json

Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8000/api/v1/clients/register" `
  -ContentType "application/json" `
  -Body $body
```

The response includes the database `id` and generated `client_id`. Registration
creates a pending client.

Approve it using the central-auth administrator API key:

```powershell
$adminKey = "replace-with-IDENTITY_ADMIN_API_KEY"
$applicationClientDbId = "1" # id returned during registration

Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8000/api/v1/admin/clients/$applicationClientDbId/approve" `
  -Headers @{ Authorization = "Bearer $adminKey" }
```

Store the returned plaintext `client_secret` immediately. The central service
stores only a hash and cannot display the secret again.

Approval response:

```json
{
  "client_id": "client_...",
  "client_secret": "secret_...",
  "message": "Store this secret securely..."
}
```

Client administration routes, when needed:

```text
GET    /api/v1/admin/clients
PATCH  /api/v1/admin/clients/{database_id}
POST   /api/v1/admin/clients/{database_id}/rotate-secret
POST   /api/v1/admin/clients/{database_id}/suspend
DELETE /api/v1/admin/clients/{database_id}
```

All `/api/v1/admin/*` routes require:

```http
Authorization: Bearer <IDENTITY_ADMIN_API_KEY>
```

### 3. Configure and initialize client-api

```powershell
cd C:\laragon\www\client-api
Copy-Item .env.example .env
php artisan key:generate
composer install
```

Set the approved central-auth credentials in `.env`:

```dotenv
APP_URL=http://127.0.0.1:8080
CENTRAL_AUTH_API_URL=http://127.0.0.1:8000/api/v1
CENTRAL_AUTH_CLIENT_ID=client_...
CENTRAL_AUTH_CLIENT_SECRET=secret_...
CENTRAL_AUTH_CONNECT_TIMEOUT=5
CENTRAL_AUTH_TIMEOUT=15
CENTRAL_AUTH_VERIFY_TLS=true
CENTRAL_AUTH_AUTH_RATE_LIMIT=10
CENTRAL_AUTH_API_RATE_LIMIT=120

CORS_ALLOWED_ORIGINS=http://localhost:3000,http://10.0.2.2:8080
```

If central-auth is running through Laragon with HTTPS, use:

```dotenv
CENTRAL_AUTH_API_URL=https://central-auth.com/api/v1
CENTRAL_AUTH_VERIFY_TLS=false
```

`CENTRAL_AUTH_VERIFY_TLS=false` disables certificate verification for the
locally trusted Laragon self-signed certificate. Keep TLS verification enabled
for production. When it is enabled, `CENTRAL_AUTH_API_URL` must use HTTPS and
the certificate must be trusted by the PHP environment.

For local SQLite:

```powershell
New-Item -ItemType File -Force database/database.sqlite
php artisan migrate
php artisan db:seed
php artisan optimize:clear
```

For MySQL/PostgreSQL, set `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
`DB_USERNAME`, and `DB_PASSWORD`, then run the same migration and seed commands.

Start the BFF:

```powershell
php artisan serve --host=127.0.0.1 --port=8080
```

Verify:

```powershell
Invoke-RestMethod http://127.0.0.1:8080/up
Invoke-RestMethod http://127.0.0.1:8080/api/v1/auth/client
```

The `/auth/client` response reports the approved central-auth client metadata.

## Public BFF API

All application routes are under `/api/v1`.

### Authentication

| Method | Route | Public/protected |
| --- | --- | --- |
| GET | `/auth/client` | Public |
| POST | `/auth/signup` | Public |
| POST | `/auth/login` | Public |
| POST | `/auth/two-factor/verify` | Public |
| POST | `/auth/token/refresh` | Public |
| GET | `/auth/me` | Bearer token |
| POST | `/auth/logout` | Bearer token |
| POST | `/auth/two-factor` | Bearer token |
| POST | `/auth/two-factor/confirm` | Bearer token |
| DELETE | `/auth/two-factor` | Bearer token |

Signup fields:

```json
{
  "first_name": "Ada",
  "middle_name": null,
  "last_name": "Lovelace",
  "email": "ada@example.test",
  "password": "StrongPass123!",
  "password_confirmation": "StrongPass123!"
}
```

Password rules require at least 12 characters, one uppercase/lowercase pair,
and a number. Signup forwards to central-auth and returns the token response.

```powershell
$body = @{
  first_name = "Ada"
  last_name = "Lovelace"
  email = "ada@example.test"
  password = "StrongPass123!"
  password_confirmation = "StrongPass123!"
} | ConvertTo-Json

Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8080/api/v1/auth/signup" `
  -ContentType "application/json" `
  -Body $body
```

Login:

```powershell
$body = @{
  email = "ada@example.test"
  password = "StrongPass123!"
} | ConvertTo-Json

$login = Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8080/api/v1/auth/login" `
  -ContentType "application/json" `
  -Body $body

$login
```

A successful login contains:

```json
{
  "token_type": "Bearer",
  "access_token": "at_...",
  "expires_in": 900,
  "refresh_token": "rt_...",
  "refresh_expires_in": 2592000,
  "scope": "openid profile email",
  "user": {}
}
```

If 2FA is enabled, login returns HTTP 202:

```json
{
  "message": "A two-factor challenge is required.",
  "two_factor": {
    "method": "email",
    "challenge_token": "..."
  }
}
```

Submit email or authenticator challenge codes:

```powershell
$body = @{
  challenge_token = "challenge_token_from_login"
  code = "123456"
} | ConvertTo-Json

Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8080/api/v1/auth/two-factor/verify" `
  -ContentType "application/json" `
  -Body $body
```

### Access and refresh tokens

Use the access token for protected BFF routes:

```powershell
$accessToken = $login.access_token
$headers = @{ Authorization = "Bearer $accessToken" }

Invoke-RestMethod `
  -Uri "http://127.0.0.1:8080/api/v1/auth/me" `
  -Headers $headers
```

The `/auth/me` response includes the identity user, local roles and
permissions, and the configured project client ID.

Refresh the access token:

```powershell
$body = @{ refresh_token = $login.refresh_token } | ConvertTo-Json

$login = Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8080/api/v1/auth/token/refresh" `
  -ContentType "application/json" `
  -Body $body
```

Refresh rotation consumes the previous refresh token. Reuse of a consumed
refresh token revokes the token family. Store refresh tokens securely and never
place them in URLs or application logs.

Logout:

```powershell
Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8080/api/v1/auth/logout" `
  -Headers $headers
```

### Two-factor management

Email 2FA:

```powershell
$body = @{
  password = "StrongPass123!"
  method = "email"
} | ConvertTo-Json

Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8080/api/v1/auth/two-factor" `
  -ContentType "application/json" `
  -Headers $headers `
  -Body $body
```

Start authenticator 2FA with the same route and `method = "authenticator"`.
The response contains authenticator provisioning data. Confirm it with:

```powershell
$body = @{ code = "123456" } | ConvertTo-Json

Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8080/api/v1/auth/two-factor/confirm" `
  -ContentType "application/json" `
  -Headers $headers `
  -Body $body
```

The confirmation returns recovery codes. Display each recovery code once and
then store them securely.

Disable:

```powershell
$body = @{ password = "StrongPass123!" } | ConvertTo-Json

Invoke-RestMethod `
  -Method Delete `
  -Uri "http://127.0.0.1:8080/api/v1/auth/two-factor" `
  -ContentType "application/json" `
  -Headers $headers `
  -Body $body
```

### Tenant-scoped users

The BFF proxies central-auth users for tenant-scoped application management:

| Method | Route | Permission |
| --- | --- | --- |
| GET | `/users` | `users.view` |
| GET | `/users/{id}` | `users.view` |
| PATCH | `/users/{id}` | `users.update` |
| DELETE | `/users/{id}` | `users.delete` |

List query parameters:

- `search`
- `status=active|suspended|deleted`
- `per_page=1..100`
- `page`

Update fields:

```json
{
  "first_name": "Ada",
  "middle_name": null,
  "last_name": "Byron",
  "status": "active",
  "email_verified_at": null
}
```

```powershell
Invoke-RestMethod `
  -Uri "http://127.0.0.1:8080/api/v1/users?search=ada&per_page=25&page=1" `
  -Headers $headers
```

An administrator user must exist locally before it can receive local RBAC roles.
The user receives the `member` role after their first successful authentication
and local synchronization.

Grant an initial role only after that first sign-in:

```powershell
php artisan central-auth:grant-role ada@example.test access-manager
```

Seeded application roles:

| Role | Permissions |
| --- | --- |
| `member` | No administrative permissions |
| `user-manager` | `users.view`, `users.update` |
| `access-manager` | All users, roles, permissions, and assignment operations |
| `super-admin` | All users, roles, permissions, and assignment operations |

For the initial administrator, set `SUPER_ADMIN_EMAIL` to the Central Auth
administrator email (default: `admin@example.com`). Alternatively, set
`SUPER_ADMIN_CENTRAL_AUTH_ID` to the Central Auth user's UUID when known.
After that account signs in once and is synchronized locally, run:

```powershell
php artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder
```

### Local role and permission management

| Area | Routes |
| --- | --- |
| Roles | `GET/POST /access-control/roles`, `GET/PATCH/DELETE /access-control/roles/{id}` |
| Permissions | `GET/POST /access-control/permissions`, `GET/PATCH/DELETE /access-control/permissions/{id}` |
| Assignments | `PUT /access-control/users/{centralAuthId}/roles` |

Create a role:

```powershell
$body = @{
  name = "support"
  permissions = @("users.view")
} | ConvertTo-Json

Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8080/api/v1/access-control/roles" `
  -ContentType "application/json" `
  -Headers $headers `
  -Body $body
```

Assign roles to a synchronized local user:

```powershell
$body = @{ roles = @("support", "member") } | ConvertTo-Json
$centralAuthUserId = "123"

Invoke-RestMethod `
  -Method Put `
  -Uri "http://127.0.0.1:8080/api/v1/access-control/users/$centralAuthUserId/roles" `
  -ContentType "application/json" `
  -Headers $headers `
  -Body $body
```

The `{centralAuthId}` must be the central-auth numeric user ID, not the local
database ID.

## How the upstream gateway works

`App\Services\CentralAuthGateway` sends every central-auth request using:

- `X-Client-Id: <CENTRAL_AUTH_CLIENT_ID>`
- `X-Client-Secret: <CENTRAL_AUTH_CLIENT_SECRET>`
- JSON request and response content
- configured connect/read timeouts
- TLS verification controlled by `CENTRAL_AUTH_VERIFY_TLS`
- bearer access tokens on protected upstream operations

Example upstream result:

```text
POST http://127.0.0.1:8000/api/v1/auth/login
X-Client-Id: client_...
X-Client-Secret: secret_...
```

Central-auth responses, including status codes and JSON bodies, are forwarded
by the BFF. HTTP 502 is returned when central-auth is unreachable.

The BFF accepts or generates an `X-Request-ID` on every request and forwards it
to central-auth. Use the returned header in correlated identity-service and BFF
logs. Incoming values are limited to safe printable identifier characters and
128 characters; malformed values are replaced. Sensitive API responses also use
`Cache-Control: no-store`.

## Operational controls

- Public authentication endpoints are limited by
  `CENTRAL_AUTH_AUTH_RATE_LIMIT` requests per minute per source IP.
- Authenticated endpoints are limited by `CENTRAL_AUTH_API_RATE_LIMIT` requests
  per minute per central identity, falling back to source IP when needed.
- Upstream connection failures and server errors return
  `central_auth_unavailable` with HTTP 502. Invalid or expired end-user tokens
  remain HTTP 401 with `invalid_token`; outages must not trigger credential loss.
- The security-header middleware sends `nosniff`, frame denial, strict
  referrer policy, restrictive browser permissions, and HSTS on HTTPS requests.
- The `member`, `user-manager`, `access-manager`, and `super-admin` roles are reserved and
  cannot be renamed or deleted through the API.
- Production workflows must use Redis/Valkey-backed cache and rate-limit
  storage for shared limits across multiple application instances.

## Flutter/mobile setup

Configure the mobile application to call this BFF:

```dotenv
API_BASE_URL=http://127.0.0.1:8080
```

Android emulator:

```dotenv
API_BASE_URL=http://10.0.2.2:8080
```

Physical device:

```dotenv
API_BASE_URL=http://192.168.1.100:8080
```

The mobile app should store access and refresh tokens using secure platform
storage and call:

```text
POST /api/v1/auth/login
POST /api/v1/auth/two-factor/verify
POST /api/v1/auth/token/refresh
GET  /api/v1/auth/me
POST /api/v1/auth/logout
```

Never place `CENTRAL_AUTH_CLIENT_ID`, `CENTRAL_AUTH_CLIENT_SECRET`, or the
central-auth administrator API key in Flutter environment variables,
`--dart-define` values, source, assets, or bundles.

## Error handling

| Status | Meaning |
| --- | --- |
| 401 | Missing, expired, invalid, suspended, or revoked access token |
| 403 | Authenticated but missing a local permission |
| 422 | Validation failed or password/credentials/challenge is incorrect |
| 502 | Central-auth is unreachable or returned an invalid non-JSON response |
| 503 | BFF is missing central-auth client credentials |

Typical JSON errors:

```json
{
  "message": "The access token is invalid or expired.",
  "error": "invalid_token"
}
```

```json
{
  "message": "The authentication service is temporarily unavailable.",
  "error": "central_auth_unavailable"
}
```

## Testing

Run the focused or complete test suites:

```powershell
php artisan test
php artisan test --filter=AuthenticationApiTest
php artisan test --filter=CentralAuthContractTest
vendor\bin\pint --test
composer check
php artisan route:list --path=api/v1
```

The contract tests verify that BFF requests use the central-auth route paths
and confidential client headers. They also verify token-outage classification,
upstream connection handling, and request-ID propagation. `composer check` is
the same local formatting and test gate used before releases.

The repository includes `.github/workflows/ci.yml`, which validates Composer
metadata, checks formatting, runs the Laravel test suite, and audits locked
production dependencies on pushes and pull requests.

## Production setup

1. Use HTTPS for `central-auth`, `client-api`, and all user-facing applications.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, and a persistent `APP_KEY`.
3. Set `CENTRAL_AUTH_VERIFY_TLS=true`. Production startup is intentionally
   blocked when Central Auth uses HTTP, TLS verification is disabled, wildcard
   CORS is configured, debug mode is enabled, or client credentials are missing.
4. Store `CENTRAL_AUTH_CLIENT_SECRET` in a deployment secret manager.
5. Restrict `CORS_ALLOWED_ORIGINS` to exact browser origins.
6. Use MySQL/PostgreSQL and shared Redis/Valkey cache and rate-limit storage.
7. Run migrations and seed only through the deployment pipeline:
   `php artisan migrate --force`.
8. Run `php artisan optimize` after deployment configuration changes.
9. Restart queue workers and recreate cached configuration after secret changes.
10. Monitor 401, 403, 422, 502, upstream timeout, and request-ID correlation
    metrics.
11. Keep dependency advisories and CI checks blocking deployment.
12. Rotate the central-auth client secret when required:
    POST `/api/v1/admin/clients/{database_id}/rotate-secret`.

After a secret rotation, update the BFF secret, clear configuration cache,
and restart the application/worker processes.

## Troubleshooting

### `503 The Central Auth client is not configured`

Set both `CENTRAL_AUTH_CLIENT_ID` and `CENTRAL_AUTH_CLIENT_SECRET`, then run:

```powershell
php artisan optimize:clear
```

### `502 The authentication service is temporarily unavailable`

- confirm central-auth is running;
- confirm `CENTRAL_AUTH_API_URL` ends with `/api/v1`;
- confirm the host can reach port 8000;
- if Laragon uses HTTPS and the log reports `SSL certificate ... self-signed certificate`,
  set `CENTRAL_AUTH_VERIFY_TLS=false` locally only and clear the config cache;
- inspect central-auth logs;
- check `CENTRAL_AUTH_CONNECT_TIMEOUT` and `CENTRAL_AUTH_TIMEOUT`.

### Login works but protected routes return 401

- confirm the bearer token is the access token, not the refresh token;
- confirm the client is still active;
- request a refresh and retry;
- check whether the token was revoked or the client was suspended.

### A user cannot receive or use a role

- the user must sign in once so the BFF synchronizes it locally;
- run `php artisan central-auth:grant-role user@example.test access-manager`;
- run `php artisan permission:cache-reset` if permissions are stale;
- grant the role using the central-auth numeric user ID for assignment routes.

### CORS errors in a browser

Set exact origins in `CORS_ALLOWED_ORIGINS` and clear configuration cache:

```dotenv
CORS_ALLOWED_ORIGINS=https://app.example.com,https://admin.example.com
```

```powershell
php artisan optimize:clear
```
