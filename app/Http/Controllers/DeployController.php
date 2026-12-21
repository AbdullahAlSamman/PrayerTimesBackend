<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Called by the CI deploy right after a release is uploaded, because the host has no SSH.
 * Runs only the migrations that ship in the release. Disabled unless DEPLOY_TOKEN is set.
 */
class DeployController extends Controller
{
    private const MIN_TOKEN_LENGTH = 32;

    public function migrate(Request $request): JsonResponse
    {
        $token = (string) config('deploy.token');

        // 404 for every failure so the endpoint is not discoverable.
        abort_unless(
            strlen($token) >= self::MIN_TOKEN_LENGTH && hash_equals($token, (string) $request->bearerToken()),
            404
        );

        Artisan::call('migrate', ['--force' => true]);
        $migrate = trim(Artisan::output());

        Artisan::call('optimize:clear');

        return response()->json(['success' => true, 'migrate' => $migrate]);
    }
}
