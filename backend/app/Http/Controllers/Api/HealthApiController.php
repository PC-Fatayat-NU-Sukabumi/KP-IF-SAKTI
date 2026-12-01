<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HealthApiController extends Controller
{
    private const REQUIRED_TABLES = [
        'users',
        'pacs',
        'anggotas',
        'kegiatans',
        'pengaturans',
    ];

    /**
     * Check application and database connectivity without exposing credentials.
     */
    public function index(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
        } catch (\Throwable) {
            return response()->json([
                'status' => 'degraded',
                'database' => 'disconnected',
                'schema_ready' => false,
            ], 503);
        }

        $missingTables = [];

        foreach (self::REQUIRED_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                $missingTables[] = $table;
            }
        }

        if ($missingTables !== []) {
            return response()->json([
                'status' => 'degraded',
                'database' => 'connected',
                'schema_ready' => false,
                'missing_tables' => $missingTables,
            ], 503);
        }

        return response()->json([
            'status' => 'ok',
            'database' => 'connected',
            'schema_ready' => true,
        ]);
    }
}
