<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class InitializeDatabase extends Command
{
    protected $signature = 'app:initialize-database';

    protected $description = 'Run fresh migrations only when the configured database is empty';

    public function handle(): int
    {
        $schema = Schema::getCurrentSchemaName();

        if (Schema::getTables($schema) !== [] || Schema::getViews($schema) !== []) {
            $this->info('Database already contains tables or views; skipping fresh migrations.');

            return self::SUCCESS;
        }

        $this->info('Database is empty; running fresh migrations.');

        return $this->call('migrate:fresh', ['--no-interaction' => true]);
    }
}
