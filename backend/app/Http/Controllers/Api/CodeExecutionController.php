<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AI\CodeExecutionService;
use Illuminate\Http\Request;

class CodeExecutionController extends Controller
{
    private CodeExecutionService $executor;

    public function __construct(CodeExecutionService $executor)
    {
        $this->executor = $executor;
    }

    /**
     * Execute JavaScript code
     * POST /api/execute/javascript
     */
    public function executeJavaScript(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'timeout' => 'nullable|integer|min:1|max:60',
        ]);

        $result = $this->executor->executeJavaScript(
            $request->input('code'),
            ['timeout' => $request->input('timeout')]
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Execute PHP code
     * POST /api/execute/php
     */
    public function executePHP(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'timeout' => 'nullable|integer|min:1|max:60',
        ]);

        $result = $this->executor->executePHP(
            $request->input('code'),
            ['timeout' => $request->input('timeout')]
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Execute Laravel commands
     * POST /api/execute/laravel
     */
    public function executeLaravel(Request $request)
    {
        $request->validate([
            'command' => 'required|string',
            'timeout' => 'nullable|integer|min:1|max:120',
        ]);

        $result = $this->executor->executeLaravel(
            $request->input('command'),
            ['timeout' => $request->input('timeout')]
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Validate code syntax
     * POST /api/execute/validate
     */
    public function validateCode(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'language' => 'required|string|in:javascript,php,html,css',
        ]);

        $result = $this->executor->validateCode(
            $request->input('code'),
            $request->input('language')
        );

        return response()->json([
            'success' => true,
            'valid' => $result['valid'],
            'errors' => $result['errors'] ?? [],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
