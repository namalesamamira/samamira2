---
name: samamira-testing
description: 'Validate Samamira changes with PHPUnit, Laravel feature tests, Playwright browser tests, Node workflow tests, Vite builds, Pint, and targeted formatting. Use when adding regression coverage, reproducing a failure, or checking blog and image workflows without touching development data.'
---

# Samamira testing workflow

Run commands from the repository root. Read
[package.json](../../../package.json),
[phpunit.xml](../../../phpunit.xml), and
[playwright.config.js](../../../playwright.config.js) before choosing commands.

## Select the smallest useful test

1. Turn the requested behavior into assertions, including failure cases and
   permissions where relevant.
2. Locate existing tests before adding another test class.
3. Use pure tests in `tests/Unit` for in-memory logic. Use Laravel feature
   tests for requests, validation, models, transactions, and authorization.
4. Reuse [BlogTestCase.php](../../../tests/BlogTestCase.php) for blog feature
   tests; it provides database refresh, roles, and Vite-independent rendering.
5. Add assertions for actual outputs, not just HTTP success. Image processing
   tests should inspect dimensions, formats, transparency, preserved original
   bytes, and ordering.

Example focused commands:

```bash
php artisan test tests/Feature/PostImagesTest.php tests/Feature/ImageResizeTest.php
php artisan test tests/Unit/TreeBuilderTest.php
```

For the full PHP suite, use `npm test` or `php artisan test`. If the host lacks
PDO SQLite or GD, run the focused command in the existing PHP container:

```bash
docker compose exec -T php-apache php artisan test tests/Feature/PostImagesTest.php tests/Feature/ImageResizeTest.php
```

[phpunit.xml](../../../phpunit.xml) configures an in-memory SQLite database.
Confirm that test configuration is effective before any database-resetting test;
do not substitute the development MySQL connection.

## Keep file and browser tests isolated

- Use `Storage::fake('blog-images')` for image feature tests, not the real
  public image directory.
- Keep migration compatibility coverage in
  [PostImageMigrationTest.php](../../../tests/Feature/PostImageMigrationTest.php).
- Extend [blog.spec.js](../../../tests/e2e/blog.spec.js) for browser behavior.
  Prefer accessible roles/labels, retrying assertions, and distinct records for
  parallel tests. Do not add arbitrary sleep calls.
- [server.js](../../../tests/e2e/server.js) creates temporary SQLite, storage,
  and image directories, seeds test-only data, and starts its own local server.
  Do not point the suite at a development or production application.

```bash
npm run playwright -- tests/e2e/blog.spec.js
```

Build changed assets before browser tests so the suite exercises current code:

```bash
npm run build
```

Install Playwright's browser only if it is missing, or use
`PLAYWRIGHT_CHROME_PATH` for an installed Chrome/Chromium executable.
`PLAYWRIGHT_PHP_BINARY` selects the PHP executable; it must support SQLite and
GD. `PLAYWRIGHT_BASE_URL` selects an unused local HTTP host/port, not an existing
site. Preserve `reuseExistingServer: false` and graceful shutdown.

## Validate supporting workflows

```bash
npm run test:dev
npm run test:backup
```

These Node tests exercise startup and restore behavior without stopping real
containers or restoring a real database. Use them when those scripts change.

For changed PHP files, run scoped `vendor/bin/pint --test <paths>`. For changed
frontend files, run scoped `npx prettier --check <paths>`. Read
[phpstan.neon](../../../phpstan.neon) and its includes before static analysis;
report missing configuration/runtime prerequisites rather than suppressing
errors. Note that `npm run lint` uses `--fix`.

Inspect script definitions rather than trusting their names:
`test:all` currently runs quality checks and Playwright, not PHPUnit.
Escalate from focused selectors to full suites only when warranted.

## Completion evidence

Report the exact commands and pass/fail results, not a fixed historical test
count. If a check fails, distinguish a regression from an environment blocker.
Ensure the browser test server stopped and temporary data was cleaned up.
Documentation-only changes do not require application builds or test suites.
