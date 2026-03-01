<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AI Code Generator Service
 * Supports multiple free AI providers for code generation
 */
class AICodeGenerator
{
    private string $provider;
    private string $apiKey;
    private string $model;
    
    // Free AI API endpoints
    private array $freeProviders = [
        'ollama' => 'http://localhost:11434/api/generate',
        'llamafile' => 'http://localhost:8080/v1/completions',
        'together' => 'https://api.together.xyz/v1/completions',
    ];

    public function __construct(string $provider, ?string $apiKey, string $model)
    {
        $this->provider = $provider;
        $this->apiKey = $apiKey ?? '';
        $this->model = $model;
    }

    /**
     * Generate code based on description
     */
    public function generateCode(string $description, array $options = []): array
    {
        $language = $options['language'] ?? 'javascript';
        $framework = $options['framework'] ?? null;
        $template = $options['template'] ?? null;

        $prompt = $this->buildPrompt($description, $language, $framework, $template);

        try {
            $response = $this->callAI($prompt);
            return [
                'success' => true,
                'code' => $response['text'] ?? $response['content'] ?? '',
                'language' => $language,
                'framework' => $framework,
                'tokens_used' => $response['tokens'] ?? 0,
            ];
        } catch (\Exception $e) {
            Log::error('AI Code Generation Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Generate a component (React, Vue, etc.)
     */
    public function generateComponent(string $name, string $type, array $props = []): array
    {
        $prompt = "Generate a {$type} component named '{$name}' with these props/properties: " . json_encode($props) . 
                  ". Include proper imports, styling, and exports. Return only the code without explanations.";

        return $this->generateCode($prompt, ['language' => 'javascript', 'framework' => $type]);
    }

    /**
     * Generate a full page
     */
    public function generatePage(string $pageName, string $description, string $framework = 'html'): array
    {
        $prompt = "Generate a complete {$framework} page for '{$pageName}'. Description: {$description}. " .
                  "Include HTML structure, CSS styling, and JavaScript functionality. " .
                  "Make it modern, responsive, and production-ready.";

        return $this->generateCode($prompt, ['language' => $framework, 'framework' => $framework]);
    }

    /**
     * Generate a full website structure
     */
    public function generateFullSite(string $siteName, array $pages, string $framework = 'laravel'): array
    {
        $prompt = "Generate a complete {$framework} project structure for '{$siteName}'. " .
                  "Pages needed: " . implode(', ', $pages) . ". " .
                  "Include routes, controllers, models, views, and necessary configuration. " .
                  "Return as a JSON structure with file paths as keys and file contents as values.";

        return $this->generateCode($prompt, ['language' => 'json', 'framework' => $framework]);
    }

    /**
     * Build the prompt for AI
     */
    private function buildPrompt(string $description, string $language, ?string $framework, ?string $template): string
    {
        $systemPrompt = "You are an expert web developer. Generate clean, modern, and production-ready code. ";
        
        if ($template) {
            $systemPrompt .= "Use this template style: {$template}. ";
        }

        $userPrompt = $description;

        if ($framework) {
            $userPrompt .= " Use {$framework} framework.";
        }

        $userPrompt .= " Language: {$language}. Return only the code without markdown formatting or explanations.";

        return $systemPrompt . "\n\n" . $userPrompt;
    }

    /**
     * Call the AI API
     */
    private function callAI(string $prompt): array
    {
        // Try different providers based on configuration
        
        // 1. Try Ollama (local, free)
        if ($this->provider === 'ollama' || empty($this->apiKey)) {
            try {
                return $this->callOllama($prompt);
            } catch (\Exception $e) {
                Log::warning('Ollama failed, trying next provider: ' . $e->getMessage());
            }
        }

        // 2. Try Llamafile (local, free)
        if ($this->provider === 'llamafile') {
            try {
                return $this->callLlamafile($prompt);
            } catch (\Exception $e) {
                Log::warning('Llamafile failed: ' . $e->getMessage());
            }
        }

        // 3. Fallback to a mock response for demo purposes
        return $this->getMockResponse($prompt);
    }

    /**
     * Call Ollama API (free, local)
     */
    private function callOllama(string $prompt): array
    {
        $response = Http::timeout(60)->post($this->freeProviders['ollama'], [
            'model' => $this->model ?? 'codellama',
            'prompt' => $prompt,
            'stream' => false,
        ]);

        if ($response->successful()) {
            return [
                'text' => $response->json('response'),
                'tokens' => strlen($response->json('response', '')),
            ];
        }

        throw new \Exception('Ollama API error: ' . $response->status());
    }

    /**
     * Call Llamafile API (free, local)
     */
    private function callLlamafile(string $prompt): array
    {
        $response = Http::timeout(60)->post($this->freeProviders['llamafile'], [
            'model' => $this->model ?? 'llama',
            'prompt' => $prompt,
            'max_tokens' => 2048,
        ]);

        if ($response->successful()) {
            return [
                'text' => $response->json('choices.0.text'),
                'tokens' => $response->json('usage.total_tokens', 0),
            ];
        }

        throw new \Exception('Llamafile API error: ' . $response->status());
    }

    /**
     * Mock response for demo when no AI is available
     */
    private function getMockResponse(string $prompt): array
    {
        // Generate appropriate mock code based on prompt
        $mockCode = $this->generateMockCode($prompt);
        
        return [
            'text' => $mockCode,
            'tokens' => strlen($mockCode),
        ];
    }

    /**
     * Generate mock code based on prompt keywords
     */
    private function generateMockCode(string $prompt): string
    {
        $prompt = strtolower($prompt);

        if (str_contains($prompt, 'react') || str_contains($prompt, 'component')) {
            return "import React from 'react';

export default function Component() {
  return (
    <div className=\"component\">
      <h1>Hello World</h1>
    </div>
  );
}";
        }

        if (str_contains($prompt, 'laravel') || str_contains($prompt, 'php')) {
            return "<?php

namespace App\\Http\\Controllers;

use Illuminate\\Http\\Request;

class PageController extends Controller
{
    public function index()
    {
        return view('welcome');
    }
}";
        }

        if (str_contains($prompt, 'vue')) {
            return "<template>
  <div class=\"component\">
    <h1>Hello World</h1>
  </div>
</template>

<script setup>
</script>

<style scoped>
.component {
  padding: 20px;
}
</style>";
        }

        // Default HTML
        return "<!DOCTYPE html>
<html lang=\"en\">
<head>
    <meta charset=\"UTF-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
    <title>Generated Page</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
    </style>
</head>
<body>
    <h1>Welcome to Your Website</h1>
    <p>Content generated by AI Website Builder</p>
</body>
</html>";
    }

    /**
     * Get available templates
     */
    public function getTemplates(): array
    {
        return [
            [
                'id' => 'portfolio',
                'name' => 'Portfolio',
                'description' => 'Personal portfolio website',
                'framework' => 'laravel',
                'pages' => ['home', 'about', 'projects', 'contact'],
            ],
            [
                'id' => 'blog',
                'name' => 'Blog',
                'description' => 'Blog with admin panel',
                'framework' => 'laravel',
                'pages' => ['home', 'posts', 'post-detail', 'about'],
            ],
            [
                'id' => 'ecommerce',
                'name' => 'E-Commerce',
                'description' => 'Online store',
                'framework' => 'laravel',
                'pages' => ['home', 'products', 'product-detail', 'cart', 'checkout'],
            ],
            [
                'id' => 'landing',
                'name' => 'Landing Page',
                'description' => 'Single landing page',
                'framework' => 'html',
                'pages' => ['index'],
            ],
            [
                'id' => 'dashboard',
                'name' => 'Admin Dashboard',
                'description' => 'Admin dashboard with charts',
                'framework' => 'react',
                'pages' => ['dashboard', 'users', 'settings'],
            ],
        ];
    }
}
