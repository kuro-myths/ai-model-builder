<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class FreeApiController extends Controller
{
    /**
     * Get API credits/status
     * GET /api/free/credits
     */
    public function credits(Request $request)
    {
        $apiKey = $request->header('X-API-Key') ?? $request->query('api_key');
        
        if (!$apiKey) {
            return response()->json([
                'success' => true,
                'credits' => [
                    'remaining' => 100,
                    'used' => 0,
                    'total' => 100,
                    'reset_at' => now()->addDay()->toIso8601String(),
                ],
                'message' => 'Free tier: 100 requests per day',
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $usage = Cache::get('api_usage_' . $apiKey, [
            'used' => 0,
            'reset_at' => now()->addDay(),
        ]);

        return response()->json([
            'success' => true,
            'credits' => [
                'remaining' => max(0, 100 - $usage['used']),
                'used' => $usage['used'],
                'total' => 100,
                'reset_at' => $usage['reset_at']->toIso8601String(),
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Register for free API access
     * POST /api/free/register
     */
    public function register(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'name' => 'nullable|string',
        ]);

        $apiKey = bin2hex(random_bytes(32));
        
        Cache::put('api_key_' . $apiKey, [
            'email' => $request->input('email'),
            'name' => $request->input('name'),
            'created_at' => now(),
        ], now()->addYear());

        return response()->json([
            'success' => true,
            'api_key' => $apiKey,
            'message' => 'Free API access granted',
            'endpoints' => [
                'POST /api/builder/generate',
                'POST /api/builder/generate/component',
                'POST /api/builder/generate/page',
                'POST /api/builder/generate/full-site',
                'POST /api/execute/javascript',
                'POST /api/execute/php',
                'POST /api/execute/laravel',
                'POST /api/version/commit',
                'GET /api/projects',
                'POST /api/projects',
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
