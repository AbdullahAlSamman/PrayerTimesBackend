<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Tests\TestCase;

class CachePruneTest extends TestCase
{
    use RefreshDatabase;

    private function provider(): AppServiceProvider
    {
        return $this->app->getProvider(AppServiceProvider::class);
    }

    private function seedCacheRows(): void
    {
        DB::table('cache')->insert([
            ['key' => 'old', 'value' => 's:1:"x";', 'expiration' => time() - 60],
            ['key' => 'live', 'value' => 's:1:"x";', 'expiration' => time() + 60],
        ]);
    }

    public function test_deletes_only_expired_rows_with_database_cache(): void
    {
        config(['cache.default' => 'database']);
        $this->seedCacheRows();

        $this->provider()->pruneExpiredCacheRows(1);

        $this->assertSame(['live'], DB::table('cache')->pluck('key')->all());
    }

    public function test_trims_cache_table_to_max_rows_keeping_newest(): void
    {
        config(['cache.default' => 'database', 'cache.max_rows' => 1000]);
        $rows = [];
        for ($i = 1; $i <= 1100; $i++) {
            $rows[] = ['key' => "k$i", 'value' => 's:1:"x";', 'expiration' => time() + 1000 + $i];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('cache')->insert($chunk);
        }

        $this->provider()->pruneExpiredCacheRows(1);

        $this->assertSame(1000, DB::table('cache')->count());
        $this->assertSame(0, DB::table('cache')->where('key', 'k1')->count());
        $this->assertSame(1, DB::table('cache')->where('key', 'k1100')->count());
    }

    public function test_leaves_rows_alone_for_other_cache_drivers(): void
    {
        config(['cache.default' => 'array']);
        $this->seedCacheRows();

        $this->provider()->pruneExpiredCacheRows(1);

        $this->assertSame(2, DB::table('cache')->count());
    }

    public function test_api_requests_work_with_database_cache(): void
    {
        config(['cache.default' => 'database']);
        // The limiter was built with the array store at boot; rebuild it on the database store.
        $this->app->forgetInstance(RateLimiter::class);
        Facade::clearResolvedInstances();
        $this->provider()->boot();

        $this->getJson('/api/prayers')->assertOk()->assertHeader('X-RateLimit-Limit', 60);
        $this->assertGreaterThan(0, DB::table('cache')->count());
    }
}
