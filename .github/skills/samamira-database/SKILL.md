---
name: samamira-database
description: 'Maintain Samamira database schemas and data safely. Use when adding Laravel migrations, checking pending migrations, preparing MySQL backups, troubleshooting database connectivity, or carrying out an explicitly requested restore or reset without affecting unrelated Docker volumes.'
---

# Samamira database maintenance

Run commands from the repository root. Read
[README.md](../../../README.md),
[database configuration](../../../config/database.php), and the relevant
migrations before making a schema or data change.

## Establish the target

1. Determine whether the task concerns the development database, a disposable
   test database, or a separately identified deployment.
2. Check this project's services and pending migrations:

   ```bash
   docker compose ps
   docker compose exec -T php-apache php artisan migrate:status
   ```

3. Use Compose service names rather than hardcoded container names.
   `DB_HOST=mysql` is a Docker-network hostname; host PHP does not necessarily
   resolve it or have the same drivers.
4. Keep credentials and database contents out of documentation and chat.
   Inspect only necessary configuration and do not print the entire `.env`.

## Make a non-destructive schema change

- Add a new migration under `database/migrations/`; do not rewrite an already
  deployed migration to change existing data.
- For data-bearing changes, establish an appropriate backup first. Prefer
  additive changes and explicit data backfills that preserve existing order
  and relationships.
- Keep model casts/fillable fields, validation, services, API resources,
  factories, and tests consistent with the new schema.
- Test upgrades from the previous representation as well as a fresh test
  database. Use [the post-image migration test](../../../tests/Feature/PostImageMigrationTest.php)
  as an example of preserving legacy data.
- Assess rollback data loss rather than assuming a `down()` method is safe.

When applying the reviewed migration to the intended database is in scope:

```bash
docker compose exec -T php-apache php artisan migrate
```

Recheck migration status and the affected application workflow. Do not replace
ordinary migrations with `migrate:fresh`.

## Back up and restore deliberately

The existing backup command is:

```bash
npm run backup:db
```

It writes a timestamped SQL file under `backups/` using the Compose MySQL
service's environment. Confirm successful exit and that the resulting file
exists and is nonempty before treating it as a usable backup. A database dump
does not back up `img/full` or other uploaded files; preserve those separately
when the maintenance operation could affect them.

`npm run restore` uses [restore-backup.js](../../../node/restore-backup.js):
it automatically selects the lexicographically latest `.sql` filename under
`backups/`. Before an explicitly requested restore, confirm both the selected
backup and the target database, and establish a rollback backup. Do not invoke
restore merely to inspect a backup.

Treat these as destructive operations, not troubleshooting shortcuts:

- `npm run fresh` and `php artisan migrate:fresh` drop tables.
- `docker compose down -v` removes project volumes.
- Restoring SQL can overwrite existing schema and data.
- Changing database/volume names does not migrate an initialized database.

Do not run any of them without an explicit request covering the target and
data loss. Development startup also has daemon-wide container side effects;
see [samamira-maintenance](../samamira-maintenance/SKILL.md).

## Keep testing separate

Use [samamira-testing](../samamira-testing/SKILL.md) for SQLite
`RefreshDatabase` feature tests and migration regression coverage.
`npm run test:backup` validates restore behavior with mocks; it does not
restore a real database. Report backup/migration results separately from
application test results.
