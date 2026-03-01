<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\AI\AICodeGenerator;
use App\Services\AI\CodeExecutionService;
use App\Services\Git\GitService;
use App\Services\Workflow\WorkflowEngine;

class AIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // AI Code Generator Service
        $this->app->singleton(AICodeGenerator::class, function ($app) {
            return new AICodeGenerator(
                config('services.ai.provider', 'ollama'),
                config('services.ai.api_key'),
                config('services.ai.model', 'codellama')
            );
        });

        // Code Execution Service
        $this->app->singleton(CodeExecutionService::class, function ($app) {
            return new CodeExecutionService();
        });

        // Git Service
        $this->app->singleton(GitService::class, function ($app) {
            return new GitService();
        });

        // Workflow Engine
        $this->app->singleton(WorkflowEngine::class, function ($app) {
            return new WorkflowEngine();
        });
    }

    public function boot(): void
    {
        //
    }
}
