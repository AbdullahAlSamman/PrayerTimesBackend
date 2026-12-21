<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Production's `prayers` table was imported from an SQL dump, so the live database has the table
 * and its data but no `migrations` table. `migrate --force` must still succeed and change nothing.
 */
class ExistingProductionDatabaseTest extends TestCase
{
    public function test_migrate_succeeds_against_a_dump_imported_database(): void
    {
        Schema::create('prayers', function ($table) {
            $table->id();
            foreach (['sDate', 'mDate', 'fajer', 'sunrise', 'duhr', 'asr', 'maghrib', 'isha'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
        DB::table('prayers')->insert(['sDate' => '2021-10-18', 'fajer' => '04:40']);
        $this->assertFalse(Schema::hasTable('migrations'));

        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));

        $this->assertSame(1, DB::table('prayers')->count());
        $this->assertSame('04:40', DB::table('prayers')->value('fajer'));
        $this->assertTrue(Schema::hasTable('cache'));
    }

    public function test_migrate_adds_missing_columns_to_a_bare_imported_table(): void
    {
        Schema::create('prayers', function ($table) {
            $table->id();
            $table->timestamps();
        });

        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));

        $this->assertTrue(Schema::hasColumns('prayers', ['sDate', 'mDate', 'fajer', 'sunrise', 'duhr', 'asr', 'maghrib', 'isha']));
    }
}
