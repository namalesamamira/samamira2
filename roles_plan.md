# Roles & Permissions Plan

> **Status**: Core implementation done (see "Implemented" notes below). Remaining items are future work.

## Goal
Add role-based access control (RBAC) that works consistently across:
- the web/admin area (session auth, `routes/admin.php`)
- the public API (`routes/api.php`), including per-role rate limiting
- a new Filament admin panel for managing users, roles, and permissions

## Package choice
- **spatie/laravel-permission** — de-facto standard for Laravel RBAC, works with both session and token/API guards, integrates cleanly with Filament via `filament-shield` conventions (we implement checks manually to keep it simple, no extra Shield package required unless requested later).
- **filament/filament** (v3, compatible with Laravel 12) — provides the admin UI for CRUD on roles/permissions/users.

## Steps

### 1. Install dependencies
```bash
composer require spatie/laravel-permission
composer require filament/filament
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan filament:install --panels
```

### 2. Database
- Run `php artisan migrate` to create `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` tables (published by Spatie).
- Add a seeder `database/seeders/RolesAndPermissionsSeeder.php` defining baseline roles (`admin`, `editor`, `author`, `api-client`) and permissions (`posts.view`, `posts.create`, `posts.update`, `posts.delete`, `categories.manage`, `menus.manage`, `users.manage`).
- Register seeder in `DatabaseSeeder`.

### 3. User model
- Add `use Spatie\Permission\Traits\HasRoles;` to `app/Models/User.php`.

### 4. Guards
- Use the default `web` guard for session-based admin/Filament access.
- Add a `sanctum` guard entry to `config/permission.php` (`'guards' => ['web', 'sanctum']`) so API tokens (via Laravel Sanctum) carry roles/permissions too.
- Install Sanctum if not already present (`composer require laravel/sanctum`, publish + migrate) to issue API tokens tied to users.

### 5. Admin web routes (`routes/admin.php`)
- Wrap existing `admin.` group middleware with role/permission checks, e.g.:
  ```php
  Route::middleware(['auth', 'role:admin|editor'])->prefix('admin')->name('admin.')->group(...)
  ```
- Use `permission:` middleware on finer-grained actions (e.g. delete routes require `posts.delete`).

### 6. API routes & rate limiting (`routes/api.php`)
- Authenticate API requests via Sanctum (`auth:sanctum`) so `$request->user()` has roles.
- Apply `permission:` middleware per endpoint group for write operations.
- Add custom rate limiters in `app/Providers/AppServiceProvider.php` (`RateLimiter::for(...)`) keyed by role, e.g.:
  ```php
  RateLimiter::for('api', function (Request $request) {
      $user = $request->user();
      if ($user?->hasRole('admin')) {
          return Limit::perMinute(300)->by($user->id);
      }
      if ($user) {
          return Limit::perMinute(120)->by($user->id);
      }
      return Limit::perMinute(30)->by($request->ip());
  });
  ```
- Apply `throttle:api` middleware to the API route group (already default in Laravel's `api` middleware group).

### 7. Middleware registration (`bootstrap/app.php`)
- Spatie's `role`, `permission`, and `role_or_permission` middleware aliases are auto-registered by the package's service provider for Laravel 11/12 — verify via `php artisan route:list` that they resolve; otherwise register aliases in `withMiddleware()`.

### 8. Filament panel
- Default panel at `/admin` (Filament's own prefix — coordinate with existing `admin.php` web prefix to avoid collision, e.g. move Filament to `/control` or keep legacy admin pages at a different prefix).
- Create Filament resources: `UserResource`, `RoleResource`, `PermissionResource` under `app/Filament/Resources`.
- Restrict panel access with `canAccessPanel()` on `User` model (only users with `admin` or `editor` role).

### 9. Authorization in controllers/policies
- Generate policies (`php artisan make:policy PostPolicy --model=Post`) that check `$user->can('posts.update')` etc., and register via `Gate`/auto-discovery.

### 10. Testing
- Feature tests: role assignment, middleware blocking unauthorized users (403), API token users respecting rate limits (429 after threshold), Filament panel access restricted to allowed roles.

### 11. Rollout
- Seed an initial `admin` user (existing user via `--seeder` or `php artisan tinker`).
- Document role/permission matrix in README or `roles_plan.md` appendix once finalized.

## Implemented in this pass
- `spatie/laravel-permission`, `laravel/sanctum`, and `filament/filament` installed (required `--ignore-platform-req=ext-iconv` / `ext-intl` locally since this dev machine lacks those extensions; Docker image should have them — verify with `php -m` inside the container).
- `config/auth.php`: added a `sanctum` guard.
- `app/Models/User.php`: added `HasApiTokens`, `HasRoles`, `FilamentUser` with `canAccessPanel()` restricted to `admin`/`editor` roles.
- `app/Providers/AppServiceProvider.php`: added role-aware `RateLimiter::for('api', ...)`.
- `routes/admin.php`: wrapped group with `role:admin|editor`; delete route additionally requires `permission:posts.delete`.
- `routes/api.php`: all routes now under `throttle:api`.
- `database/seeders/RolesAndPermissionsSeeder.php`: seeds `admin`, `editor`, `author`, `api-client` roles and baseline permissions; called from `DatabaseSeeder`, which also assigns `admin` to the seeded test user.
- Filament panel installed at **`/control`** (changed from the default `/admin` to avoid colliding with the existing `routes/admin.php` prefix) with resources for `UserResource` (with role multi-select), `RoleResource` (with permission multi-select), and `PermissionResource`.

## Remaining / not yet done
- Run `php artisan migrate` inside the actual app environment (Docker) to create the `roles`/`permissions`/`personal_access_tokens` tables — not run here because local PHP has no DB driver.
- The public API (`routes/api.php`) currently only exposes read-only `GET` endpoints; there are no authenticated write endpoints yet, so Sanctum/`permission:` middleware for mutations isn't wired up until those endpoints exist.
- Add feature tests for role middleware, panel access, and rate-limit behavior.
- Consider adding `filament/spatie-laravel-permission-plugin` or `filament-shield` later if more granular Filament-specific permission UI is needed.

