<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Workflow\WorkflowEngine;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    private WorkflowEngine $engine;

    public function __construct(WorkflowEngine $engine)
    {
        $this->engine = $engine;
    }

    /**
     * Get all workflow templates
     * GET /api/workflows/templates
     */
    public function templates()
    {
        return response()->json([
            'success' => true,
            'templates' => $this->engine->getTemplates(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Execute a workflow
     * POST /api/workflows/execute
     */
    public function execute(Request $request)
    {
        $request->validate([
            'workflow_id' => 'required|string',
            'params' => 'nullable|array',
            'params.name' => 'nullable|string',
            'params.framework' => 'nullable|string',
            'params.pages' => 'nullable|array',
            'params.components' => 'nullable|array',
        ]);

        $result = $this->engine->execute(
            $request->input('workflow_id'),
            $request->input('params', [])
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get workflow run status
     * GET /api/workflows/runs/{runId}
     */
    public function runStatus(string $runId)
    {
        $run = $this->engine->getRunStatus($runId);

        if (!$run) {
            return response()->json([
                'success' => false,
                'error' => 'Workflow run not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'run' => $run,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * List all workflow runs
     * GET /api/workflows/runs
     */
    public function runs(Request $request)
    {
        $limit = $request->input('limit', 20);
        $runs = $this->engine->listRuns($limit);

        return response()->json([
            'success' => true,
            'runs' => $runs,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
