<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class DashboardController extends Controller
{
    /**
     * Get dashboard stats
     * GET /api/dashboard/stats
     */
    public function stats()
    {
        $projectsDir = storage_path('app/projects');
        $workflowsDir = storage_path('app/workflows');
        $sandboxDir = storage_path('app/sandbox');

        $projectCount = 0;
        $totalFiles = 0;
        if (File::exists($projectsDir)) {
            $dirs = File::directories($projectsDir);
            $projectCount = count($dirs);
            foreach ($dirs as $dir) {
                $totalFiles += count(File::allFiles($dir));
            }
        }

        $workflowRuns = 0;
        $workflowSuccess = 0;
        if (File::exists($workflowsDir)) {
            $files = File::files($workflowsDir);
            $workflowRuns = count($files);
            foreach ($files as $file) {
                $data = json_decode(File::get($file->getPathname()), true);
                if (($data['status'] ?? '') === 'completed') {
                    $workflowSuccess++;
                }
            }
        }

        return response()->json([
            'success' => true,
            'stats' => [
                'projects' => $projectCount,
                'total_files' => $totalFiles,
                'workflow_runs' => $workflowRuns,
                'workflow_success_rate' => $workflowRuns > 0 ? round(($workflowSuccess / $workflowRuns) * 100) : 0,
                'api_calls_today' => 0,
                'disk_usage' => $this->getDiskUsage($projectsDir),
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get recent activity
     * GET /api/dashboard/activity
     */
    public function activity()
    {
        $activities = [];

        // Recent projects
        $projectsDir = storage_path('app/projects');
        if (File::exists($projectsDir)) {
            foreach (File::directories($projectsDir) as $dir) {
                $metaFile = $dir . '/project.json';
                $meta = File::exists($metaFile) ? json_decode(File::get($metaFile), true) : [];
                $activities[] = [
                    'type' => 'project_created',
                    'icon' => 'fa-folder-plus',
                    'color' => '#6366f1',
                    'message' => 'Project "' . ($meta['name'] ?? basename($dir)) . '" created',
                    'timestamp' => $meta['created_at'] ?? \Carbon\Carbon::createFromTimestamp(File::lastModified($dir))->toIso8601String(),
                ];
            }
        }

        // Recent workflow runs
        $workflowsDir = storage_path('app/workflows');
        if (File::exists($workflowsDir)) {
            foreach (File::files($workflowsDir) as $file) {
                $data = json_decode(File::get($file->getPathname()), true);
                if ($data) {
                    $activities[] = [
                        'type' => 'workflow_' . ($data['status'] ?? 'unknown'),
                        'icon' => ($data['status'] ?? '') === 'completed' ? 'fa-check-circle' : 'fa-times-circle',
                        'color' => ($data['status'] ?? '') === 'completed' ? '#22c55e' : '#ef4444',
                        'message' => 'Workflow "' . ($data['workflow_name'] ?? 'Unknown') . '" ' . ($data['status'] ?? 'unknown'),
                        'timestamp' => $data['completed_at'] ?? $data['started_at'] ?? now()->toIso8601String(),
                    ];
                }
            }
        }

        // Sort by timestamp descending
        usort($activities, fn($a, $b) => strcmp($b['timestamp'], $a['timestamp']));

        return response()->json([
            'success' => true,
            'activities' => array_slice($activities, 0, 20),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get system info
     * GET /api/dashboard/system
     */
    public function system()
    {
        return response()->json([
            'success' => true,
            'system' => [
                'php_version' => phpversion(),
                'laravel_version' => app()->version(),
                'os' => PHP_OS_FAMILY,
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
                'node_available' => $this->commandExists('node'),
                'git_available' => $this->commandExists('git'),
                'composer_available' => $this->commandExists('composer'),
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get directory disk usage in human readable format
     */
    private function getDiskUsage(string $dir): string
    {
        if (!File::exists($dir)) return '0 B';
        
        $size = 0;
        foreach (File::allFiles($dir) as $file) {
            $size += $file->getSize();
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $power = $size > 0 ? floor(log($size, 1024)) : 0;
        return round($size / pow(1024, $power), 2) . ' ' . $units[$power];
    }

    private function commandExists(string $command): bool
    {
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
        $cmd = $isWindows ? 'where' : 'which';
        exec("$cmd $command 2>&1", $output, $code);
        return $code === 0;
    }
}
