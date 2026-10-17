## Local development workflow

This project uses an npm-first workflow with Laravel as the application runtime and Vite as the frontend build/watch tool.

### Development & Server

- `npm run dev` — starts the Vite dev server on 0.0.0.0 for frontend development with HMR
- `npm run build` — performs a production frontend build (runs `build:less` first)
- `npm run ssh` — opens a bash shell into the running PHP-Apache container as www-data

Open the Laravel application at `http://localhost:8081`, matching `APP_URL`
and Apache's published port. Vite's `http://localhost:5173` serves frontend
assets and HMR, not the Laravel application. `APP_URL` does not open a listening
port. If browsing from another machine, use the server's hostname or IP instead
of `localhost` and set `APP_URL` accordingly.

### Docker Infrastructure

- `npm run down` — stops Docker services (compose down)
- `npm run permissions:fix` — fixes Docker permissions on storage/bootstrap folders (run as root)
- `npm run predev` — automatically runs before `npm run dev`, stops all running Docker containers, starts this project's mysql and php-apache containers, and initializes an empty database

**Warning:** Development startup stops every running container on the current
Docker daemon, including unrelated projects and databases, to free published
ports. This project's containers are recreated to restore networking after a
failed port binding; their named database volume is preserved. Other containers
and volumes are not removed. Other projects stay stopped;
only this project's services are started again. MySQL must pass its connection
health check before PHP-Apache starts. Startup then runs
`php artisan app:initialize-database` inside the PHP container, using a
non-interactive container exec rather than opening a shell that would block Vite.
The command checks the configured database and runs `migrate:fresh` without
seeding only if it contains no tables or views. Existing data is never
automatically reset, and pending migrations on an existing database are not run.
If Docker startup, the database check, or migrations fail, startup exits with
an error and Vite does not launch.
`npm run test:dev` tests this sequence without stopping real containers.

### PHP runtime

The PHP-Apache image uses PHP 8.4 to satisfy Composer's `^8.4.1` requirement.
IMAP is installed through PECL because PHP 8.4 no longer bundles that extension.
After changing the PHP image or extension configuration, rebuild and replace
only the PHP container:

```bash
docker compose build --pull php-apache
docker compose up -d --no-deps --force-recreate php-apache
docker compose exec php-apache php -v
docker compose exec php-apache composer check-platform-reqs
```

The database container and its volume are not recreated by these commands.

### PHP debugging with Xdebug and VS Code

This setup is for Docker and VS Code running on the same local computer, not
the separate Pi deployment. Run the commands below from this application
directory, using its [docker-compose.yml](docker-compose.yml). The parent
directory's Docker stack is a different environment.

The local debugging connection is:

```text
Browser -> localhost:8081 -> PHP-Apache container
                             -> host.docker.internal:9003 -> VS Code
```

Xdebug is installed and enabled by [config/php-apache/Dockerfile](config/php-apache/Dockerfile).
The bind-mounted the config from [custom.php.ini](config/php-apache/custom.php.ini)
```

Compose adds `host.docker.internal:host-gateway` through `extra_hosts` on the
`php-apache` service so PHP can reach the Linux host. Xdebug connects outbound
to VS Code; do not publish port 9003 on the container.

#### Configure VS Code

1. Open this application directory as the VS Code workspace.
2. Install **PHP Debug** by **Xdebug** (`xdebug.php-debug`).
3. Use the shared `.vscode/launch.json` configuration included in the repository.

```json
{
    "version": "0.2.0",
    "configurations": [
        {
            "name": "Listen for Xdebug",
            "type": "php",
            "request": "launch",
            "hostname": "0.0.0.0",
            "port": 9003,
            "pathMappings": {
                "/var/www/html": "${workspaceFolder}"
            }
        }
    ]
}
```

Compose mounts the application at `/var/www/html`. The path mapping must point
to that directory, not `/var/www/project/samamira` from the Pi stack. If opening
the parent repository as the workspace instead, map `/var/www/html` to
`${workspaceFolder}/samamira`.

After changing the Dockerfile, rebuild and replace only PHP:

```bash
docker compose build php-apache
docker compose up -d --no-deps php-apache
docker compose exec php-apache php --ri xdebug
```

After changing only the bind-mounted PHP INI settings, run
`docker compose restart php-apache`. After changing `extra_hosts`, run
`docker compose up -d --no-deps php-apache` to apply the Compose change.

#### Allow the connection through UFW

The working local setup required allowing the Docker network to reach the
host's debugger. Identify the PHP container's network and inspect its subnet:

```bash
docker inspect "$(docker compose ps -q php-apache)" \
    --format '{{range $name, $network := .NetworkSettings.Networks}}{{$name}}{{println}}{{end}}'
# Replace samamira_back below if the command above reports another network.
docker network inspect samamira_back --format '{{json .IPAM.Config}}'
```

For the current `172.20.0.0/16` subnet, allow only that network:

```bash
sudo ufw allow from 172.20.0.0/16 to any port 9003 proto tcp comment 'Xdebug from local Docker'
```

Use the actual subnet reported on your machine; Docker network addresses can
change when networks are recreated. Do not disable the firewall or allow port
9003 from everywhere. VS Code listens on all IPv4 interfaces in this
configuration, so keep access restricted to the trusted local Docker network.

#### Start a debugging session

1. Set a breakpoint on `return view('welcome');` in [routes/web.php](routes/web.php).
2. Select **Listen for Xdebug** in Run and Debug, then press **F5**.
3. Visit `http://localhost:8081/?XDEBUG_TRIGGER=1`.
4. Inspect variables and step through PHP. The browser waits while execution
   is paused; resume with **F5** to complete the request.

The query parameter works without a browser extension. An optional Xdebug
helper extension can set a debugging cookie: select Xdebug and enable Debug.
No specific IDE key is required by the current configuration. To stop triggering
sessions, remove the query parameter and disable any debugging cookie.

#### Troubleshooting

```bash
# Confirm the extension and its active settings.
docker compose exec php-apache php --ri xdebug
# Confirm VS Code is listening on Linux.
ss -ltnp 'sport = :9003'
# Inspect connection attempts after a triggered request.
docker compose exec php-apache tail -n 40 /tmp/xdebug.log
```

- **Extension not present:** rebuild the local `php-apache` image, not the Pi's
  `php_service` image, and recreate the PHP container.
- **Timeout connecting to debugging client:** the trigger was received, but
  Xdebug cannot reach VS Code. Check the listener, host mapping, and firewall
  rule against the current Docker subnet. This was the blocker in the local setup.
- **Connected, but no breakpoint hit:** check the path mapping and that the
  requested route executes the breakpoint. Temporarily add `"stopOnEntry": true`
  to the launch configuration to pause at the PHP entry point.
- **INI changes not taking effect:** restart PHP-Apache; checking CLI settings
  alone does not reload Apache's PHP configuration.

The log is inside the container and is lost when it is recreated. Remove
`xdebug.log` and restart PHP once troubleshooting is finished if persistent
connection logging is unnecessary. Xdebug is for local PHP debugging, not a
replacement for automated tests. Keep it disabled (`xdebug.mode=off`) or omit it
from the publicly accessible production/Pi runtime.

### Starting a new project

Copy `.env.example` to `.env` and set `APP_NAME` to the new project name.
Use letters, digits, or underscores, starting with a letter so the name works
for both Docker and MySQL. The template derives `DB_DATABASE="${APP_NAME}"`
and `DB_TEST_DATABASE="${APP_NAME}_test"`, keeping Laravel and Docker aligned.

Docker Compose reads `.env` automatically and names containers
`mysql-${APP_NAME}` and `php-apache-${APP_NAME}`. The MySQL volume is named
`${COMPOSE_PROJECT_NAME}_mysql-${APP_NAME}`; Compose defaults its project name
to the directory name. A new project name selects a separate volume, and MySQL
creates `DB_DATABASE` on its first startup with an empty volume.

The current project's `.env` is unchanged, retaining its existing `database`
database and volume. Changing `DB_DATABASE` on an initialized volume does not
create or rename a database. Stop the old stack before changing names and never
use `docker compose down -v` unless you intend to delete its data.
If running old and new projects simultaneously, give the new project different
published ports. Exported shell variables override `.env` values in Compose.

### Testing & Quality

With `SENTRY_LARAVEL_DSN` configured for your GlitchTip project, visit
`/debug-glitchtip` to report a test exception, or `/debug-glitchtip-log` to capture
`Test GlitchTip info!` as an info-level message event without throwing an
exception. The latter returns JSON with the captured event ID, or HTTP 503 if
the SDK does not capture the event. Capture does not confirm server delivery;
check the event in GlitchTip. These debug endpoints should not be exposed to
untrusted users in production.

- `npm run test` — runs PHP unit and feature tests with PHPUnit
- `npm run test:unit` — runs PHP unit tests only
- `npm run test:feature` — runs PHP feature tests only
- `npm run test:quality` — runs typecheck and format check
- `npm run test:all` — runs all quality checks, tests, and Playwright e2e tests
- `npm run playwright` — runs Playwright e2e tests
- `npm run playwright:ui` — runs Playwright tests with interactive UI
- `npm run playwright:write` — generates Playwright test code (codegen)
- `npm run ci` — runs lint, lint:php, test, and build (CI pipeline)

### Code Quality & Linting

- `npm run lint` — lints and fixes JavaScript/Vue files in resources/js with ESLint
- `npm run format` — formats JavaScript/Vue/CSS files with Prettier
- `npm run format:check` — checks format compliance without fixing
- `npm run lint:php` — analyzes PHP code with PHPStan (static analysis)
- `npm run lint:php:fix` — fixes PHP code issues with Laravel Pint
- `npm run typecheck` — runs TypeScript type checking (no emit)

### Database & Backups

- `npm run backup:db` — creates a MySQL database dump in `backups/`
- `npm run restore` — restores the latest database backup from `backups/`
- `npm run fresh` — runs migrations fresh and seeds the database inside the PHP-Apache container (drops all tables)

For manual setup or resetting the database, enter the PHP-Apache container,
which includes the MySQL PDO driver and can resolve `DB_HOST=mysql`:

```bash
npm run ssh
# Destructive: drops all tables before rerunning migrations.
php artisan migrate:fresh
exit
```

`npm run dev` initializes an empty database automatically before launching Vite.
To start only the containers for manual setup, run
`docker compose up -d mysql php-apache` first. For a non-destructive schema update
on an existing database, run `php artisan migrate` inside `npm run ssh`.
Running `php artisan` directly outside the container uses
the host's PHP installation; it needs its own extensions and cannot use the
Docker-only `mysql` hostname without different connection settings.

Backup and restore use the Compose `mysql` service, so npm and Node do not need
their own `.env` loader or hardcoded container names. The MySQL clients use the
service's `MYSQL_USER`, `MYSQL_PASSWORD`, and `MYSQL_DATABASE` settings.
Restore selects the latest `.sql` filename from the project's `backups/`
directory and reports failures without printing a success message.
`npm run test:backup` tests restore behavior without accessing a real database.

### Route files

All `.php` files under `routes/` are discovered recursively at bootstrap:

- `web.php`, `web/**/*.php`, and other PHP files outside the reserved folders
  load with Laravel's `web` middleware.
- `api.php` and `api/**/*.php` load with `api` middleware and the `/api` prefix.
- `console.php` and `console/**/*.php` register Artisan commands, not HTTP routes.

For example, a `/users` route in `routes/api/v1/users.php` becomes `/api/users`.
Directory names do not add URL segments; declare any additional prefixes in the
route files themselves. Files load in sorted relative-path order within each
group. Put specific routes before overlapping catch-all routes.

No bootstrap edit is required when adding a route file. Do not manually require
discovered files from another route file, or they will register twice. Keep
helpers and non-route PHP code outside `routes/`. HTTP route caching remains
Laravel-native: after adding or editing files in a cached deployment, run
`php artisan route:cache` inside `npm run ssh` to rebuild the cache, or
`php artisan route:clear` for uncached development.

### GlitchTip error reporting

Set `SENTRY_LARAVEL_DSN` in `.env` to the project's GlitchTip DSN. GlitchTip uses
the Sentry Laravel SDK; `Integration::handles($exceptions)` in `bootstrap/app.php`
connects Laravel's exception reporting to that SDK.
After changing the DSN, clear cached configuration inside the container:

```bash
npm run ssh
php artisan config:clear
exit
```

Visiting `/debug-glitchtip` deliberately throws `Test GlitchTip error!`.
An HTTP 500 response is expected, even when reporting succeeds. Check the
GlitchTip project's issues for the event; the error page itself is not an
acknowledgment of delivery. `SENTRY_TRACES_SAMPLE_RATE` controls performance
tracing, not exception reporting.

The feature test verifies the exception-reporting hook using a mocked Sentry
hub, without sending an event to an external service.

### Dependency Updates

- `npm run upgrade:laravel` — updates Laravel framework and dependencies, clears all caches
- `npm run upgrade:npm` — checks for outdated npm packages and installs updates
- `npm run upgrade:all` — runs both Laravel and npm upgrades

### Cache & Cleanup

- `npm run clean` — clears Laravel caches, config, routes, views and framework folders
- (Runs cache:clear, config:clear, route:clear, view:clear, optimize:clear)

### Frontend Build Tools

- `npm run build:less` — compiles LESS to CSS (style.css and style.min.css)
- `npm run watch:less` — watches LESS files and auto-compiles on save
- `npm run compile_ts` — compiles TypeScript files
- `npm run watch:ts` — watches TypeScript files and auto-compiles on save
- `npm run sprites` — generates SVG sprite assets

### Typical workflow

1. `npm run dev` — starts Vite dev server (predev hook auto-starts Docker)
2. Work on frontend code in `resources/` and PHP code in `app/`
3. Use `npm run lint`, `npm run format`, and `npm run test` during development
4. `npm run build` when ready for production
5. `npm run backup:db` before major schema changes
