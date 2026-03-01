<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AI\AICodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AIBuilderController extends Controller
{
    private AICodeGenerator $aiGenerator;

    public function __construct(AICodeGenerator $aiGenerator)
    {
        $this->aiGenerator = $aiGenerator;
    }

    /**
     * Generate code based on description
     * POST /api/builder/generate
     */
    public function generate(Request $request)
    {
        $request->validate([
            'description' => 'required|string|min:5',
            'language' => 'nullable|string|in:javascript,php,html,css,react,vue,laravel',
            'framework' => 'nullable|string',
            'template' => 'nullable|string',
        ]);

        $result = $this->aiGenerator->generateCode(
            $request->input('description'),
            [
                'language' => $request->input('language', 'javascript'),
                'framework' => $request->input('framework'),
                'template' => $request->input('template'),
            ]
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Generate a component
     * POST /api/builder/generate/component
     */
    public function generateComponent(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:1',
            'type' => 'required|string|in:react,vue,angular,web-component',
            'props' => 'nullable|array',
        ]);

        $result = $this->aiGenerator->generateComponent(
            $request->input('name'),
            $request->input('type'),
            $request->input('props', [])
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Generate a page
     * POST /api/builder/generate/page
     */
    public function generatePage(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:1',
            'description' => 'required|string|min:5',
            'framework' => 'nullable|string|in:html,react,vue,laravel',
        ]);

        $result = $this->aiGenerator->generatePage(
            $request->input('name'),
            $request->input('description'),
            $request->input('framework', 'html')
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Generate a full site
     * POST /api/builder/generate/full-site
     */
    public function generateFullSite(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:1',
            'pages' => 'required|array|min:1',
            'pages.*' => 'string',
            'framework' => 'nullable|string|in:laravel,react,vue,html',
        ]);

        $result = $this->aiGenerator->generateFullSite(
            $request->input('name'),
            $request->input('pages'),
            $request->input('framework', 'laravel')
        );

        return response()->json([
            'success' => $result['success'],
            'data' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get available templates
     * GET /api/builder/templates
     */
    public function templates()
    {
        return response()->json([
            'success' => true,
            'templates' => $this->aiGenerator->getTemplates(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get a specific template
     * GET /api/builder/templates/{id}
     */
    public function getTemplate(string $id)
    {
        $templates = $this->aiGenerator->getTemplates();
        $template = collect($templates)->firstWhere('id', $id);

        if (!$template) {
            return response()->json([
                'success' => false,
                'error' => 'Template not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'template' => $template,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
