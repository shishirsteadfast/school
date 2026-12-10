<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    use ApiResponse;

    /**
     * Report basic runtime and database connectivity health.
     */
    public function __invoke(): JsonResponse
    {
        $dbConnected = false;

        try {
            DB::connection()->getPdo();
            $dbConnected = true;
        } catch (Throwable) {
            $dbConnected = false;
        }

        return $this->success([
            'app' => config('app.name'),
            'timezone' => config('app.timezone'),
            'locale' => app()->getLocale(),
            'currency' => 'BDT',
            'database_connected' => $dbConnected,
        ], 'System status retrieved');
    }
}
