<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InitializeDatabaseTest extends TestCase
{
    public function test_it_initializes_an_empty_database(): void
    {
        $this->assertSame([], Schema::getTables());

        $this->artisan('app:initialize-database')
            ->expectsOutput('Database is empty; running fresh migrations.')
            ->assertSuccessful();

        $this->assertTrue(Schema::hasTable('migrations'));
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasColumn('users', 'google_id'));
    }

    public function test_it_preserves_existing_tables_and_data_without_a_migrations_table(): void
    {
        Schema::create('existing_data', function (Blueprint $table) {
            $table->string('value');
        });
        DB::table('existing_data')->insert(['value' => 'keep me']);

        $this->artisan('app:initialize-database')
            ->expectsOutput('Database already contains tables or views; skipping fresh migrations.')
            ->assertSuccessful();

        $this->assertSame('keep me', DB::table('existing_data')->value('value'));
        $this->assertFalse(Schema::hasTable('migrations'));
    }

    public function test_it_does_not_reset_a_database_with_only_a_migrations_table(): void
    {
        $this->artisan('migrate:install')->assertSuccessful();

        $this->artisan('app:initialize-database')->assertSuccessful();

        $this->assertTrue(Schema::hasTable('migrations'));
        $this->assertFalse(Schema::hasTable('users'));
    }

    public function test_it_preserves_existing_views(): void
    {
        DB::statement('CREATE VIEW existing_view AS SELECT 1 AS value');

        $this->artisan('app:initialize-database')
            ->expectsOutput('Database already contains tables or views; skipping fresh migrations.')
            ->assertSuccessful();

        $this->assertSame(1, (int) DB::selectOne('SELECT value FROM existing_view')->value);
        $this->assertFalse(Schema::hasTable('migrations'));
    }
}
