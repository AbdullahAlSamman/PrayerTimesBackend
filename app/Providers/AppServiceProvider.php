<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Chance (1 in N) that an API request also deletes expired database cache rows.
     */
    public const CACHE_PRUNE_ODDS = 200;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Same limit the app had before the upgrade: 60 requests a minute per IP.
        RateLimiter::for('api', function (Request $request) {
            $this->pruneExpiredCacheRows();

            return Limit::perMinute(60)->by($request->ip());
        });
    }

    /**
     * Laravel never deletes expired rows of the database cache store, so on shared hosting
     * without cron or MySQL events we clear them ourselves on roughly 1 request in 200.
     * Does nothing for other cache drivers and never lets a cleanup error break a request.
     */
    public function pruneExpiredCacheRows(int $odds = self::CACHE_PRUNE_ODDS): void
    {
        if (config('cache.default') !== 'database' || random_int(1, $odds) !== 1) {
            return;
        }

        try {
            $store = config('cache.stores.database');

            DB::connection($store['connection'] ?? null)
                ->table($store['table'])
                ->where('expiration', '<=', time())
                ->delete();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
