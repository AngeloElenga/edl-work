<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Vérifie que l'API et la base de données répondent.
 * Utilisé par le frontend et la supervision.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('select 1');
            $database = 'ok';
        } catch (Throwable) {
            $database = 'unavailable';
        }

        $healthy = $database === 'ok';

        return ApiResponse::success([
            'status' => $healthy ? 'ok' : 'degraded',
            'api_version' => 'v1',
            'database' => $database,
            'time' => now()->toIso8601String(),
        ], status: $healthy ? 200 : 503);
    }
}
