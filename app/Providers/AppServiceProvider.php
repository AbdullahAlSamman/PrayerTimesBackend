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
     * without cron or MySQL events we clear them ourselves on roughly 1 request in 200,
     * and also trim the table to cache.max_rows rows.
     * Does nothing for other cache drivers and never lets a cleanup error break a request.
     */
    public function pruneExpiredCacheRows(int $odds = self::CACHE_PRUNE_ODDS): void
    {
        if (config('cache.default') !== 'database' || random_int(1, $odds) !== 1) {
            return;
        }

        try {
            $store = config('cache.stores.database');

            $table = DB::connection($store['connection'] ?? null)->table($store['table']);

            (clone $table)->where('expiration', '<=', time())->delete();

            // Hard cap: keep only the newest rows, deleting the excess (one batch per run).
            $max = max(1, (int) config('cache.max_rows', 1000));
            $excess = (clone $table)
                ->orderByDesc('expiration')
                ->orderBy('key')
                ->offset($max)
                ->limit(1000)
                ->pluck('key');

            if ($excess->isNotEmpty()) {
                $table->whereIn('key', $excess->all())->delete();
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
