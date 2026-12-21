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
