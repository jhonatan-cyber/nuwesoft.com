<?php

namespace App\Jobs;

use App\Contracts\StorageServiceInterface;
use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class CaptureScreenshot implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    /**
     * @param  int  $projectId  The project to attach images to
     * @param  array  $pages  Array of ['url' => '...', 'name' => '...']
     * @param  array|null  $auth  Auth config: loginUrl, username, password, selectors
     * @param  int  $width  Viewport width
     * @param  int  $height  Viewport height
     */
    public function __construct(
        public int $projectId,
        public array $pages = [],
        public ?array $auth = null,
        public int $width = 1440,
        public int $height = 900,
    ) {}

    public function handle(StorageServiceInterface $storage): void
    {
        $project = Project::find($this->projectId);
        if (! $project) {
            return;
        }

        // Create temp directory
        $tempDir = storage_path('app/temp/screenshots/' . $project->id);
        File::makeDirectory($tempDir, 0755, true, true);

        // Build config JSON for the script
        $config = [
            'pages' => $this->pages,
            'auth' => $this->auth,
        ];
        $input = json_encode($config);

        // Find node binary
        $nodePath = $this->findNodePath();
        $scriptPath = base_path('scripts/capture-screenshot.cjs');

        // Run the screenshot script
        $result = Process::timeout(90)
            ->env([
                'NODE_PATH' => base_path('node_modules'),
                'PLAYWRIGHT_BROWSERS_PATH' => env('PLAYWRIGHT_BROWSERS_PATH', ''),
            ])
            ->run([
                $nodePath,
                $scriptPath,
                $input,
                $tempDir,
                (string) $this->width,
                (string) $this->height,
            ]);

        if (! $result->successful()) {
            report(new \RuntimeException("Screenshot capture failed: " . $result->errorOutput()));

            return;
        }

        $output = json_decode($result->output(), true);
        if (! $output || ! $output['success']) {
            report(new \RuntimeException("Screenshot script reported failure: " . $result->output()));

            return;
        }

        // Upload each captured screenshot to Cloudinary
        $maxOrder = $project->images()->max('order_index') ?? -1;

        foreach ($output['pages'] as $page) {
            if (! $page['success']) {
                continue;
            }

            $filePath = $tempDir . '/' . $page['filename'];
            if (! file_exists($filePath)) {
                continue;
            }

            $uploadResult = $storage->upload($filePath, 'projects');

            ProjectImage::create([
                'project_id' => $this->projectId,
                'image_url' => $uploadResult['secure_url'],
                'public_id' => $uploadResult['public_id'],
                'order_index' => ++$maxOrder,
                'alt' => $page['name'] ? "Screenshot: {$page['name']}" : "Screenshot de {$project->name}",
            ]);

            // Cleanup
            File::delete($filePath);
        }

        // Cleanup temp directory
        File::deleteDirectory($tempDir);
    }

    private function findNodePath(): string
    {
        $paths = ['node', 'bun', 'node.exe', 'bun.exe'];

        foreach ($paths as $path) {
            $result = Process::run("where {$path} 2>NUL");
            if ($result->successful() && trim($result->output()) !== '') {
                return trim(explode("\n", $result->output())[0]);
            }
        }

        return 'node';
    }
}
