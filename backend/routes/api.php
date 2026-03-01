<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AIBuilderController;
use App\Http\Controllers\Api\CodeExecutionController;
use App\Http\Controllers\Api\VersionController;
use App\Http\Controllers\Api\WorkflowController;
use App\Http\Controllers\Api\DashboardController;

/*
|--------------------------------------------------------------------------
| API Routes - AI Website Builder
|--------------------------------------------------------------------------
*/

// AI Builder Routes
Route::prefix('builder')->group(function () {
    Route::post('/generate', [AIBuilderController::class, 'generate']);
    Route::post('/generate/component', [AIBuilderController::class, 'generateComponent']);
    Route::post('/generate/page', [AIBuilderController::class, 'generatePage']);
    Route::post('/generate/full-site', [AIBuilderController::class, 'generateFullSite']);
    Route::get('/templates', [AIBuilderController::class, 'templates']);
    Route::get('/templates/{id}', [AIBuilderController::class, 'getTemplate']);
});

// Code Execution Routes
Route::prefix('execute')->group(function () {
    Route::post('/javascript', [CodeExecutionController::class, 'executeJavaScript']);
    Route::post('/php', [CodeExecutionController::class, 'executePHP']);
    Route::post('/laravel', [CodeExecutionController::class, 'executeLaravel']);
    Route::post('/validate', [CodeExecutionController::class, 'validateCode']);
});

// Version Control Routes
Route::prefix('version')->group(function () {
    Route::post('/init', [VersionController::class, 'init']);
    Route::post('/commit', [VersionController::class, 'commit']);
    Route::get('/logs', [VersionController::class, 'logs']);
    Route::post('/checkout', [VersionController::class, 'checkout']);
    Route::get('/diff', [VersionController::class, 'diff']);
    Route::post('/branch', [VersionController::class, 'branch']);
    Route::get('/branches', [VersionController::class, 'branches']);
});

// Project Management Routes
Route::prefix('projects')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\ProjectController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\ProjectController::class, 'create']);
    Route::get('/{id}', [\App\Http\Controllers\Api\ProjectController::class, 'show']);
    Route::put('/{id}', [\App\Http\Controllers\Api\ProjectController::class, 'update']);
    Route::delete('/{id}', [\App\Http\Controllers\Api\ProjectController::class, 'delete']);
    Route::get('/{id}/files', [\App\Http\Controllers\Api\ProjectController::class, 'files']);
    Route::get('/{id}/download', [\App\Http\Controllers\Api\ProjectController::class, 'download']);
});

// Free API Access Routes
Route::prefix('free')->group(function () {
    Route::get('/status', function () {
        return response()->json([
            'status' => 'active',
            'message' => 'Free API is running',
            'endpoints' => [
                'POST /api/builder/generate',
                'POST /api/builder/generate/component',
                'POST /api/execute/javascript',
                'POST /api/execute/php',
                'POST /api/version/commit',
                'GET /api/projects'
            ]
        ]);
    });
    
    Route::get('/credits', [\App\Http\Controllers\Api\FreeApiController::class, 'credits']);
    Route::post('/register', [\App\Http\Controllers\Api\FreeApiController::class, 'register']);
});

// Health Check
Route::get('/health', function () {
    return response()->json([
        'status' => 'healthy',
        'timestamp' => now()->toIso8601String(),
        'version' => '2.0.0'
    ]);
});

// Workflow Routes
Route::prefix('workflows')->group(function () {
    Route::get('/templates', [WorkflowController::class, 'templates']);
    Route::post('/execute', [WorkflowController::class, 'execute']);
    Route::get('/runs', [WorkflowController::class, 'runs']);
    Route::get('/runs/{runId}', [WorkflowController::class, 'runStatus']);
});

// Dashboard Routes
Route::prefix('dashboard')->group(function () {
    Route::get('/stats', [DashboardController::class, 'stats']);
    Route::get('/activity', [DashboardController::class, 'activity']);
    Route::get('/system', [DashboardController::class, 'system']);
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
