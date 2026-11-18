---
name: samamira-maintenance
description: 'Maintain the Samamira Laravel application. Use when diagnosing local startup, Docker or PHP runtime problems, Vite asset builds, dependency changes, Laravel caches, routing discovery, or environment configuration.'
---

# Samamira application maintenance

Run commands from the repository root.

## Establish the problem

1. Read [README.md](../../../README.md) and the relevant
   [package scripts](../../../package.json).
2. Inspect `git status --short` and preserve existing work.
3. Identify the affected surface before editing:
   - Laravel backend: `app/`, `routes/`, `config/`, `database/`.
   - Blade and bundled frontend source: `resources/`.
   - Public runtime and legacy pages: `public_html/`.
4. Inspect the specific error, request, or failing command. Do not start a
   dependency upgrade, reset a database, or restart unrelated projects as a
   generic troubleshooting step.

## Inspect the runtime safely

```bash
docker compose ps
docker compose exec -T php-apache php -v
docker compose exec -T php-apache php artisan about
```

The Laravel application normally runs at `http://localhost:8081`.
Vite's `http://localhost:5173` is an asset/HMR server, not the application.
Use Compose service names `php-apache` and `mysql`, not hardcoded container
names or names from another project.

Read [the startup script](../../../node/start-dev.js) before starting development.
`npm run dev` invokes `predev`, which stops **all running containers on the
Docker daemon**, including unrelated projects. Do not invoke that hook as a
routine health check. When starting just this project's existing services is
appropriate, use `docker compose up -d mysql php-apache`.

The host PHP installation can differ from container PHP. Confirm required
extensions in the runtime actually executing the command. Do not bypass
Composer platform checks to claim that the application runtime is healthy.

## Make the scoped change

- Edit frontend source and build with Vite rather than patching generated
  `public_html/build` assets. Do not add new work to legacy gulp tasks.
- Reuse the existing Blade, vanilla JavaScript/jQuery, Alpine, and SortableJS
  patterns appropriate to the affected feature.
- Route discovery is handled by
  [RouteFiles.php](../../../app/Support/RouteFiles.php). New PHP route files
  under `routes/` are discovered recursively; do not manually require them
  from another discovered route file.
- Read [composer.json](../../../composer.json) and lockfiles before changing
  dependencies. Keep manifest/lock changes together and avoid unrelated
  upgrades.
- Document new environment keys with placeholders in
  [.env.example](../../../.env.example). Do not expose local `.env` values.

## Build and clear only the relevant cache

```bash
npm run build
docker compose exec -T php-apache php artisan config:clear
docker compose exec -T php-apache php artisan route:clear
docker compose exec -T php-apache php artisan view:clear
```

Run only the commands relevant to the change, not the whole block blindly.
`npm run build` includes the LESS prebuild. Check available scripts before
selecting a watcher; the current scripts include `watch:less` and `watch:ts`.
Do not assume a generic `watch` alias exists.

Avoid `npm run clean` as a first response: it clears multiple runtime
directories, including sessions. After PHP image changes, follow the README's
PHP-only rebuild procedure without recreating the database volume.

## Verify and report

Use [samamira-testing](../samamira-testing/SKILL.md) for focused validation and
[samamira-database](../samamira-database/SKILL.md) for schema/data operations.
Confirm the original failure is resolved in the intended runtime. Report
changed behavior, commands/results, and any remaining environment limitation;
do not equate an HTTP response or captured GlitchTip event ID with confirmed
external error-report delivery.
