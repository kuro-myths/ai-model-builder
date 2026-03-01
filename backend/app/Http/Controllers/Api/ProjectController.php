<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Git\GitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    private GitService $git;
    private string $projectsDir;

    public function __construct(GitService $git)
    {
        $this->git = $git;
        $this->projectsDir = storage_path('app/projects');
        
        if (!File::exists($this->projectsDir)) {
            File::makeDirectory($this->projectsDir, 0755, true);
        }
    }

    /**
     * List all projects
     * GET /api/projects
     */
    public function index(Request $request)
    {
        $projects = [];
        
        if (File::exists($this->projectsDir)) {
            $dirs = File::directories($this->projectsDir);
            
            foreach ($dirs as $dir) {
                $id = basename($dir);
                $files = File::files($dir);
                
                $lastModified = File::lastModified($dir);
                $projects[] = [
                    'id' => $id,
                    'name' => $id,
                    'files_count' => count($files),
                    'created_at' => $lastModified ? \Carbon\Carbon::createFromTimestamp($lastModified)->toIso8601String() : now()->toIso8601String(),
                    'updated_at' => $lastModified ? \Carbon\Carbon::createFromTimestamp($lastModified)->toIso8601String() : null,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'projects' => $projects,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Create a new project
     * POST /api/projects
     */
    public function create(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:1',
            'framework' => 'nullable|string|in:laravel,react,vue,html,vanilla',
            'template' => 'nullable|string',
        ]);

        $projectId = Str::slug($request->input('name')) . '-' . Str::random(6);
        $projectPath = $this->projectsDir . '/' . $projectId;

        try {
            // Create project directory
            File::makeDirectory($projectPath, 0755, true);

            // Initialize Git
            $this->git->init($projectId, $request->input('name'));

            // Create basic project structure based on framework
            $framework = $request->input('framework', 'vanilla');
            $this->createProjectStructure($projectPath, $framework);

            return response()->json([
                'success' => true,
                'project' => [
                    'id' => $projectId,
                    'name' => $request->input('name'),
                    'framework' => $framework,
                    'path' => $projectPath,
                ],
                'timestamp' => now()->toIso8601String(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get project details
     * GET /api/projects/{id}
     */
    public function show(string $id)
    {
        $projectPath = $this->projectsDir . '/' . $id;

        if (!File::exists($projectPath)) {
            return response()->json([
                'success' => false,
                'error' => 'Project not found',
            ], 404);
        }

        // Get git status
        $status = $this->git->status($id);
        
        // Get recent commits
        $logs = $this->git->logs($id, 5);

        return response()->json([
            'success' => true,
            'project' => [
                'id' => $id,
                'path' => $projectPath,
                'git_status' => $status,
                'recent_commits' => $logs['commits'] ?? [],
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Update project
     * PUT /api/projects/{id}
     */
    public function update(Request $request, string $id)
    {
        $projectPath = $this->projectsDir . '/' . $id;

        if (!File::exists($projectPath)) {
            return response()->json([
                'success' => false,
                'error' => 'Project not found',
            ], 404);
        }

        // For now, just update the name (stored in project.json)
        $projectFile = $projectPath . '/project.json';
        
        if ($request->has('name')) {
            $data = File::exists($projectFile) 
                ? json_decode(File::get($projectFile), true) 
                : [];
            
            $data['name'] = $request->input('name');
            File::put($projectFile, json_encode($data, JSON_PRETTY_PRINT));
        }

        return response()->json([
            'success' => true,
            'message' => 'Project updated',
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Delete project
     * DELETE /api/projects/{id}
     */
    public function delete(string $id)
    {
        $projectPath = $this->projectsDir . '/' . $id;

        if (!File::exists($projectPath)) {
            return response()->json([
                'success' => false,
                'error' => 'Project not found',
            ], 404);
        }

        try {
            File::deleteDirectory($projectPath);

            return response()->json([
                'success' => true,
                'message' => 'Project deleted',
                'timestamp' => now()->toIso8601String(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * List project files
     * GET /api/projects/{id}/files
     */
    public function files(string $id)
    {
        $projectPath = $this->projectsDir . '/' . $id;

        if (!File::exists($projectPath)) {
            return response()->json([
                'success' => false,
                'error' => 'Project not found',
            ], 404);
        }

        $files = $this->getDirectoryTree($projectPath, $projectPath);

        return response()->json([
            'success' => true,
            'files' => $files,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Download project as zip
     * GET /api/projects/{id}/download
     */
    public function download(string $id)
    {
        $projectPath = $this->projectsDir . '/' . $id;

        if (!File::exists($projectPath)) {
            return response()->json([
                'success' => false,
                'error' => 'Project not found',
            ], 404);
        }

        // Create a temporary zip file
        $zipPath = storage_path('app/downloads/' . $id . '.zip');
        $zipDir = storage_path('app/downloads');
        
        if (!File::exists($zipDir)) {
            File::makeDirectory($zipDir, 0755, true);
        }

        // Use PHP ZipArchive for cross-platform compatibility
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return response()->json(['success' => false, 'error' => 'Failed to create zip file'], 500);
        }

        $files = \Illuminate\Support\Facades\File::allFiles($projectPath);
        foreach ($files as $file) {
            $relativePath = str_replace($projectPath . DIRECTORY_SEPARATOR, '', $file->getPathname());
            $zip->addFile($file->getPathname(), $relativePath);
        }
        $zip->close();

        return response()->download($zipPath, $id . '.zip')->deleteFileAfterSend(true);
    }

    /**
     * Create project structure based on framework
     */
    private function createProjectStructure(string $path, string $framework): void
    {
        switch ($framework) {
            case 'laravel':
                $this->createLaravelStructure($path);
                break;
            case 'react':
                $this->createReactStructure($path);
                break;
            case 'vue':
                $this->createVueStructure($path);
                break;
            default:
                $this->createVanillaStructure($path);
        }

        // Save project metadata
        File::put($path . '/project.json', json_encode([
            'framework' => $framework,
            'created_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT));
    }

    private function createLaravelStructure(string $path): void
    {
        File::makeDirectory($path . '/routes', 0755, true);
        File::makeDirectory($path . '/resources/views', 0755, true);
        File::put($path . '/routes/web.php', "<?php\n\nRoute::get('/', function () {\n    return view('welcome');\n});\n");
        File::put($path . '/routes/api.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('/hello', function () {\n    return ['message' => 'Hello API'];\n});\n");
        File::put($path . '/resources/views/welcome.blade.php', "<!DOCTYPE html>\n<html>\n<head>\n    <title>Welcome</title>\n</head>\n<body>\n    <h1>Welcome to Laravel</h1>\n</body>\n</html>\n");
    }

    private function createReactStructure(string $path): void
    {
        File::makeDirectory($path . '/src', 0755, true);
        File::put($path . '/src/App.js', "import React from 'react';\n\nfunction App() {\n  return (\n    <div className=\"App\">\n      <h1>Hello React</h1>\n    </div>\n  );\n}\n\nexport default App;\n");
        File::put($path . '/src/index.js', "import React from 'react';\nimport ReactDOM from 'react-dom';\nimport App from './App';\n\nReactDOM.render(<App />, document.getElementById('root'));\n");
    }

    private function createVueStructure(string $path): void
    {
        File::makeDirectory($path . '/src', 0755, true);
        File::put($path . '/src/App.vue', "<template>\n  <div id=\"app\">\n    <h1>Hello Vue</h1>\n  </div>\n</template>\n\n<script>\nexport default {\n  name: 'App'\n}\n</script>\n");
    }

    private function createVanillaStructure(string $path): void
    {
        File::put($path . '/index.html', "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n    <meta charset=\"UTF-8\">\n    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n    <title>My Website</title>\n    <link rel=\"stylesheet\" href=\"style.css\">\n</head>\n<body>\n    <h1>Hello World</h1>\n    <script src=\"script.js\"></script>\n</body>\n</html>\n");
        File::put($path . '/style.css', "body {\n    font-family: Arial, sans-serif;\n    margin: 0;\n    padding: 20px;\n}\n");
        File::put($path . '/script.js', "console.log('Hello World');\n");
    }

    /**
     * Get directory tree
     */
    private function getDirectoryTree(string $path, string $basePath): array
    {
        $items = [];
        $files = File::files($path);
        $directories = File::directories($path);

        foreach ($files as $file) {
            $relativePath = str_replace($basePath . '/', '', $file->getPathname());
            $items[] = [
                'name' => $file->getFilename(),
                'path' => $relativePath,
                'type' => 'file',
                'size' => $file->getSize(),
            ];
        }

        foreach ($directories as $directory) {
            $relativePath = str_replace($basePath . '/', '', $directory);
            if (basename($directory) !== '.git') {
                $items[] = [
                    'name' => basename($directory),
                    'path' => $relativePath,
                    'type' => 'directory',
                    'children' => $this->getDirectoryTree($directory, $basePath),
                ];
            }
        }

        return $items;
    }
}
