<?php

namespace App\Services\Git;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

/**
 * Git Service for Version Control
 * Provides Git operations for the AI Website Builder
 */
class GitService
{
    private string $projectsDir;

    public function __construct()
    {
        $this->projectsDir = storage_path('app/projects');
        if (!File::exists($this->projectsDir)) {
            File::makeDirectory($this->projectsDir, 0755, true);
        }
    }

    /**
     * Initialize a new Git repository
     */
    public function init(string $projectId, string $name): array
    {
        $projectPath = $this->projectsDir . '/' . $projectId;

        try {
            // Create project directory
            if (!File::exists($projectPath)) {
                File::makeDirectory($projectPath, 0755, true);
            }

            // Initialize Git
            $process = new Process(['git', 'init'], $projectPath);
            $process->setTimeout(30);
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            // Create initial commit
            $this->createInitialCommit($projectPath);

            return [
                'success' => true,
                'path' => $projectPath,
                'message' => 'Git repository initialized',
            ];

        } catch (\Exception $e) {
            Log::error('Git init error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Commit changes
     */
    public function commit(string $projectId, string $message, array $files = []): array
    {
        $projectPath = $this->projectsDir . '/' . $projectId;

        try {
            // Add files
            if (empty($files)) {
                $process = new Process(['git', 'add', '.'], $projectPath);
            } else {
                $process = new Process(array_merge(['git', 'add'], $files), $projectPath);
            }
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            // Configure git user if not set
            $this->configureGit($projectPath);

            // Commit
            $process = new Process(['git', 'commit', '-m', $message], $projectPath);
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            // Get commit hash
            $hashProcess = new Process(['git', 'rev-parse', 'HEAD'], $projectPath);
            $hashProcess->run();
            $commitHash = trim($hashProcess->getOutput());

            return [
                'success' => true,
                'message' => 'Changes committed',
                'commit_hash' => $commitHash,
            ];

        } catch (\Exception $e) {
            Log::error('Git commit error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get commit logs
     */
    public function logs(string $projectId, int $limit = 10): array
    {
        $projectPath = $this->projectsDir . '/' . $projectId;

        try {
            $process = new Process([
                'git', 'log',
                '--oneline',
                '-n', (string)$limit,
                '--pretty=format:%h|%s|%an|%ad|%ai'
            ], $projectPath);
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            $output = $process->getOutput();
            $commits = [];

            foreach (explode("\n", trim($output)) as $line) {
                if (empty($line)) continue;
                
                $parts = explode('|', $line);
                if (count($parts) >= 5) {
                    $commits[] = [
                        'hash' => $parts[0],
                        'message' => $parts[1],
                        'author' => $parts[2],
                        'date' => $parts[3] . ' ' . ($parts[4] ?? ''),
                    ];
                }
            }

            return [
                'success' => true,
                'commits' => $commits,
            ];

        } catch (\Exception $e) {
            Log::error('Git log error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Checkout to a specific commit or branch
     */
    public function checkout(string $projectId, string $ref): array
    {
        $projectPath = $this->projectsDir . '/' . $projectId;

        try {
            $process = new Process(['git', 'checkout', $ref], $projectPath);
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            return [
                'success' => true,
                'message' => "Checked out to {$ref}",
            ];

        } catch (\Exception $e) {
            Log::error('Git checkout error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get diff between two refs
     */
    public function diff(string $projectId, string $from, string $to = 'HEAD'): array
    {
        $projectPath = $this->projectsDir . '/' . $projectId;

        try {
            $process = new Process(['git', 'diff', $from, $to], $projectPath);
            $process->run();

            return [
                'success' => true,
                'diff' => $process->getOutput(),
            ];

        } catch (\Exception $e) {
            Log::error('Git diff error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a new branch
     */
    public function branch(string $projectId, string $branchName, bool $checkout = false): array
    {
        $projectPath = $this->projectsDir . '/' . $projectId;

        try {
            $process = new Process(['git', 'branch', $branchName], $projectPath);
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            // If checkout requested
            if ($checkout) {
                $checkoutProcess = new Process(['git', 'checkout', $branchName], $projectPath);
                $checkoutProcess->run();
            }

            return [
                'success' => true,
                'message' => "Branch '{$branchName}' created" . ($checkout ? ' and checked out' : ''),
            ];

        } catch (\Exception $e) {
            Log::error('Git branch error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * List all branches
     */
    public function branches(string $projectId): array
    {
        $projectPath = $this->projectsDir . '/' . $projectId;

        try {
            $process = new Process(['git', 'branch', '-a'], $projectPath);
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            $output = $process->getOutput();
            $branches = [];

            foreach (explode("\n", trim($output)) as $line) {
                $line = trim($line);
                if (empty($line)) continue;
                
                $isCurrent = str_starts_with($line, '*');
                $name = trim($line, '* ');
                
                $branches[] = [
                    'name' => $name,
                    'current' => $isCurrent,
                ];
            }

            return [
                'success' => true,
                'branches' => $branches,
            ];

        } catch (\Exception $e) {
            Log::error('Git branches error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get status of repository
     */
    public function status(string $projectId): array
    {
        $projectPath = $this->projectsDir . '/' . $projectId;

        try {
            $process = new Process(['git', 'status', '--porcelain'], $projectPath);
            $process->run();

            $output = $process->getOutput();
            $files = [];

            foreach (explode("\n", trim($output)) as $line) {
                if (empty($line)) continue;
                
                $status = substr($line, 0, 2);
                $file = substr($line, 3);
                
                $files[] = [
                    'file' => $file,
                    'status' => $this->parseStatus($status),
                ];
            }

            return [
                'success' => true,
                'files' => $files,
                'clean' => empty($files),
            ];

        } catch (\Exception $e) {
            Log::error('Git status error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Add a file to the project
     */
    public function addFile(string $projectId, string $path, string $content): array
    {
        $projectPath = $this->projectsDir . '/' . $projectId;
        $fullPath = $projectPath . '/' . $path;

        try {
            // Ensure directory exists
            $dir = dirname($fullPath);
            if (!File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            // Write file
            File::put($fullPath, $content);

            return [
                'success' => true,
                'path' => $path,
            ];

        } catch (\Exception $e) {
            Log::error('Add file error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get a file from the project
     */
    public function getFile(string $projectId, string $path): ?string
    {
        $projectPath = $this->projectsDir . '/' . $projectId;
        $fullPath = $projectPath . '/' . $path;

        if (File::exists($fullPath)) {
            return File::get($fullPath);
        }

        return null;
    }

    /**
     * Configure git user (needed for commits)
     */
    private function configureGit(string $projectPath): void
    {
        $process = new Process([
            'git', 'config', 'user.email', 'ai-builder@localhost'
        ], $projectPath);
        $process->run();

        $process = new Process([
            'git', 'config', 'user.name', 'AI Builder'
        ], $projectPath);
        $process->run();
    }

    /**
     * Create initial commit
     */
    private function createInitialCommit(string $projectPath): void
    {
        // Create a .gitkeep file
        File::put($projectPath . '/.gitkeep', '');

        $process = new Process(['git', 'add', '.'], $projectPath);
        $process->run();

        $this->configureGit($projectPath);

        $process = new Process([
            'git', 'commit', '-m', 'Initial commit by AI Website Builder'
        ], $projectPath);
        $process->run();
    }

    /**
     * Parse git status codes
     */
    private function parseStatus(string $status): string
    {
        $statusMap = [
            'M' => 'modified',
            'A' => 'added',
            'D' => 'deleted',
            'R' => 'renamed',
            'C' => 'copied',
            'U' => 'unmerged',
            '?' => 'untracked',
            '!' => 'ignored',
        ];

        // Check working tree status (index 1), fallback to index status (index 0)
        if (isset($status[1]) && isset($statusMap[$status[1]])) {
            return $statusMap[$status[1]];
        }
        if (isset($status[0]) && isset($statusMap[$status[0]])) {
            return $statusMap[$status[0]];
        }
        return 'unknown';
    }
}
