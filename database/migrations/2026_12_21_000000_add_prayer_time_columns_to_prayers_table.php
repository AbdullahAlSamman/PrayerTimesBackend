<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The production table was filled from an external SQL dump, so these columns
 * already exist there. Each one is only added when missing, which makes this a
 * no-op on production and gives fresh installs and tests a usable schema.
 */
return new class extends Migration
{
    private const COLUMNS = ['sDate', 'mDate', 'fajer', 'sunrise', 'duhr', 'asr', 'maghrib', 'isha'];

    public function up(): void
    {
        foreach (self::COLUMNS as $column) {
            if (Schema::hasColumn('prayers', $column)) {
                continue;
            }

            Schema::table('prayers', function (Blueprint $table) use ($column) {
                $column === 'sDate'
                    ? $table->string($column)->nullable()->index()
                    : $table->string($column)->nullable();
            });
        }
    }

    public function down(): void
    {
        // Intentionally empty: the columns may belong to the original dump.
    }
};
