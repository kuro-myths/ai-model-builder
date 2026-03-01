<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Git\GitService;
use Illuminate\Http\Request;

class VersionController extends Controller
{
    private GitService $git;

    public function __construct(GitService $git)
    {
        $this->git = $git;
    }

    /**
     * Initialize Git repository
     * POST /api/version/init
     */
    public function init(Request $request)
    {
        $request->validate([
            'project_id' => 'required|string',
            'name' => 'required|string',
        ]);

        $result = $this->git->init(
            $request->input('project_id'),
            $request->input('name')
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Commit changes
     * POST /api/version/commit
     */
    public function commit(Request $request)
    {
        $request->validate([
            'project_id' => 'required|string',
            'message' => 'required|string|min:1',
            'files' => 'nullable|array',
        ]);

        $result = $this->git->commit(
            $request->input('project_id'),
            $request->input('message'),
            $request->input('files', [])
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get commit logs
     * GET /api/version/logs
     */
    public function logs(Request $request)
    {
        $request->validate([
            'project_id' => 'required|string',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $result = $this->git->logs(
            $request->input('project_id'),
            $request->input('limit', 10)
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Checkout to a commit or branch
     * POST /api/version/checkout
     */
    public function checkout(Request $request)
    {
        $request->validate([
            'project_id' => 'required|string',
            'ref' => 'required|string',
        ]);

        $result = $this->git->checkout(
            $request->input('project_id'),
            $request->input('ref')
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get diff between commits
     * GET /api/version/diff
     */
    public function diff(Request $request)
    {
        $request->validate([
            'project_id' => 'required|string',
            'from' => 'required|string',
            'to' => 'nullable|string',
        ]);

        $result = $this->git->diff(
            $request->input('project_id'),
            $request->input('from'),
            $request->input('to', 'HEAD')
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Create a new branch
     * POST /api/version/branch
     */
    public function branch(Request $request)
    {
        $request->validate([
            'project_id' => 'required|string',
            'name' => 'required|string',
            'checkout' => 'nullable|boolean',
        ]);

        $result = $this->git->branch(
            $request->input('project_id'),
            $request->input('name'),
            $request->input('checkout', false)
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * List all branches
     * GET /api/version/branches
     */
    public function branches(Request $request)
    {
        $request->validate([
            'project_id' => 'required|string',
        ]);

        $result = $this->git->branches($request->input('project_id'));

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
