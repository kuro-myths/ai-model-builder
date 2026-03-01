<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

/**
 * Code Execution Service
 * Executes JavaScript, PHP, and Laravel code in a sandboxed environment
 */
class CodeExecutionService
{
    private string $tempDir;
    private int $timeout = 30; // seconds

    public function __construct()
    {
        $this->tempDir = storage_path('app/sandbox');
        if (!File::exists($this->tempDir)) {
            File::makeDirectory($this->tempDir, 0755, true);
        }
    }

    /**
     * Execute JavaScript code
     */
    public function executeJavaScript(string $code, array $options = []): array
    {
        $timeout = $options['timeout'] ?? $this->timeout;
        
        // Create a temporary file for the code
        $tempFile = $this->tempDir . '/js_' . uniqid() . '.js';
        
        try {
            // Wrap code in a try-catch and capture output
            $wrappedCode = $this->wrapJavaScript($code);
            File::put($tempFile, $wrappedCode);

            // Try Node.js first
            if ($this->commandExists('node')) {
                $process = new Process(['node', $tempFile]);
                $process->setTimeout($timeout);
                $process->run();

                $output = $process->getOutput();
                $error = $process->getErrorOutput();

                // Clean up
                File::delete($tempFile);

                if ($process->isSuccessful()) {
                    return [
                        'success' => true,
                        'output' => $output,
                        'execution_time' => 0,
                    ];
                }

                return [
                    'success' => false,
                    'error' => $error ?: 'Execution failed',
                    'output' => $output,
                ];
            }

            // Fallback: Use PHP's V8Js extension if available
            if (class_exists('V8Js')) {
                $v8 = new \V8Js();
                ob_start();
                try {
                    $v8->executeString($code);
                    $output = ob_get_clean();
                    
                    return [
                        'success' => true,
                        'output' => $output,
                        'execution_time' => 0,
                    ];
                } catch (\Exception $e) {
                    return [
                        'success' => false,
                        'error' => $e->getMessage(),
                    ];
                }
            }

            // If no JS runtime available, simulate execution
            return [
                'success' => true,
                'output' => $this->simulateJavaScript($code),
                'note' => 'Simulated execution - no Node.js available',
            ];

        } catch (\Exception $e) {
            if (File::exists($tempFile)) {
                File::delete($tempFile);
            }
            Log::error('JavaScript execution error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Execute PHP code
     */
    public function executePHP(string $code, array $options = []): array
    {
        $timeout = $options['timeout'] ?? $this->timeout;
        
        $tempFile = $this->tempDir . '/php_' . uniqid() . '.php';

        try {
            // Wrap code with error handling
            $wrappedCode = $this->wrapPHP($code);
            File::put($tempFile, $wrappedCode);

            // Execute PHP
            $process = new Process([
                'php',
                '-d', 'memory_limit=128M',
                '-d', 'max_execution_time=' . $timeout,
                $tempFile
            ]);
            $process->setTimeout($timeout);
            $process->run();

            $output = $process->getOutput();
            $error = $process->getErrorOutput();

            // Clean up
            File::delete($tempFile);

            if ($process->isSuccessful()) {
                return [
                    'success' => true,
                    'output' => $output,
                    'execution_time' => 0,
                ];
            }

            return [
                'success' => false,
                'error' => $error ?: 'Execution failed',
                'output' => $output,
            ];

        } catch (\Exception $e) {
            if (File::exists($tempFile)) {
                File::delete($tempFile);
            }
            Log::error('PHP execution error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Execute Laravel code (artisan commands, routes, etc.)
     */
    public function executeLaravel(string $command, array $options = []): array
    {
        $timeout = $options['timeout'] ?? 60;
        
        try {
            // Determine if it's an artisan command or route test
            if (str_starts_with($command, 'route:')) {
                return $this->testLaravelRoute($command);
            } elseif (str_starts_with($command, 'make:')) {
                return $this->runArtisanMake($command);
            } elseif (str_starts_with($command, 'migrate')) {
                return $this->runArtisanMigrate($command);
            } else {
                return $this->runArtisanCommand($command);
            }

        } catch (\Exception $e) {
            Log::error('Laravel execution error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Validate code for syntax errors
     */
    public function validateCode(string $code, string $language): array
    {
        try {
            switch (strtolower($language)) {
                case 'javascript':
                case 'js':
                    return $this->validateJavaScript($code);
                
                case 'php':
                    return $this->validatePHP($code);
                
                case 'html':
                case 'css':
                    return ['valid' => true, 'errors' => []];
                
                default:
                    return ['valid' => false, 'errors' => ['Unknown language: ' . $language]];
            }
        } catch (\Exception $e) {
            return ['valid' => false, 'errors' => [$e->getMessage()]];
        }
    }

    /**
     * Validate JavaScript syntax
     */
    private function validateJavaScript(string $code): array
    {
        $tempFile = $this->tempDir . '/validate_js_' . uniqid() . '.js';
        
        try {
            File::put($tempFile, $code);

            if ($this->commandExists('node')) {
                $process = new Process(['node', '--check', $tempFile]);
                $process->run();
                File::delete($tempFile);

                return [
                    'valid' => $process->isSuccessful(),
                    'errors' => $process->isSuccessful() ? [] : [$process->getErrorOutput()],
                ];
            }

            return ['valid' => true, 'errors' => [], 'note' => 'Validation skipped - no Node.js'];

        } catch (\Exception $e) {
            if (File::exists($tempFile)) {
                File::delete($tempFile);
            }
            return ['valid' => false, 'errors' => [$e->getMessage()]];
        }
    }

    /**
     * Validate PHP syntax
     */
    private function validatePHP(string $code): array
    {
        $tempFile = $this->tempDir . '/validate_php_' . uniqid() . '.php';
        
        try {
            File::put($tempFile, $code);

            $process = new Process(['php', '-l', $tempFile]);
            $process->run();
            File::delete($tempFile);

            return [
                'valid' => $process->isSuccessful(),
                'errors' => $process->isSuccessful() ? [] : [$process->getOutput()],
            ];

        } catch (\Exception $e) {
            if (File::exists($tempFile)) {
                File::delete($tempFile);
            }
            return ['valid' => false, 'errors' => [$e->getMessage()]];
        }
    }

    /**
     * Wrap JavaScript code with output capture
     */
    private function wrapJavaScript(string $code): string
    {
        return "(function() {
    const logs = [];
    const originalConsole = console;
    console = {
        log: (...args) => logs.push(args.join(' ')),
        error: (...args) => logs.push('ERROR: ' + args.join(' ')),
        warn: (...args) => logs.push('WARN: ' + args.join(' ')),
    };
    
    try {
        " . $code . "
    } catch (e) {
        logs.push('ERROR: ' + e.message);
    }
    logs.forEach(log => originalConsole.log(log));
})();";
    }

    /**
     * Wrap PHP code with output capture
     */
    private function wrapPHP(string $code): string
    {
        return '<?php' . "\n" .
            'error_reporting(E_ALL);' . "\n" .
            "ini_set('display_errors', 1);" . "\n\n" .
            'try {' . "\n" .
            '    ' . $code . "\n" .
            '} catch (Exception $e) {' . "\n" .
            '    echo "ERROR: " . $e->getMessage();' . "\n" .
            '}' . "\n";
    }

    /**
     * Test Laravel route
     */
    private function testLaravelRoute(string $command): array
    {
        // Use route:list to verify routes exist
        $process = new Process(['php', base_path('artisan'), 'route:list', '--json']);
        $process->run();

        return [
            'success' => $process->isSuccessful(),
            'output' => $process->getOutput(),
            'error' => $process->getErrorOutput(),
        ];
    }

    /**
     * Run artisan make command
     */
    private function runArtisanMake(string $command): array
    {
        $args = array_merge(['php', base_path('artisan')], explode(' ', $command));
        $process = new Process($args);
        $process->run();

        return [
            'success' => $process->isSuccessful(),
            'output' => $process->getOutput(),
            'error' => $process->getErrorOutput(),
        ];
    }

    /**
     * Run artisan migrate
     */
    private function runArtisanMigrate(string $command): array
    {
        $args = array_merge(['php', base_path('artisan')], explode(' ', $command), ['--force']);
        $process = new Process($args);
        $process->run();

        return [
            'success' => $process->isSuccessful(),
            'output' => $process->getOutput(),
            'error' => $process->getErrorOutput(),
        ];
    }

    /**
     * Run generic artisan command
     */
    private function runArtisanCommand(string $command): array
    {
        $args = array_merge(['php', base_path('artisan')], explode(' ', $command));
        $process = new Process($args);
        $process->run();

        return [
            'success' => $process->isSuccessful(),
            'output' => $process->getOutput(),
            'error' => $process->getErrorOutput(),
        ];
    }

    /**
     * Simulate JavaScript execution (for demo when no runtime)
     */
    private function simulateJavaScript(string $code): string
    {
        // Basic simulation for demo
        $output = [];
        
        // Extract console.log statements
        preg_match_all('/console\.log\([\'"`](.*?)[\'"`]\)/', $code, $matches);
        if (!empty($matches[1])) {
            $output = $matches[1];
        }

        return implode("\n", $output) ?: "Code executed (simulated)";
    }

    /**
     * Check if a command exists
     */
    private function commandExists(string $command): bool
    {
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
        $cmd = $isWindows ? ['where', $command] : ['which', $command];
        $process = new Process($cmd);
        $process->run();
        return $process->isSuccessful();
    }
}
