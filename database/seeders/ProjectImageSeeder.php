<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

/**
 * Attaches a versioned local cover to the demo projects created by ProjectSeeder.
 *
 * In the dashboard, images are uploaded to Cloudinary through a queued job, which
 * needs credentials and network access. The demo dataset instead ships covers in
 * public/images/projects, so the public portfolio and the dashboard render without
 * any external service. Projects that already have images are left untouched, and
 * the files carry no Cloudinary public_id because they are served by the app.
 */
class ProjectImageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Project::query()->whereDoesntHave('images')->get() as $project) {
            $relativePath = "images/projects/{$project->slug}.jpg";

            if (! is_file(public_path($relativePath))) {
                continue;
            }

            $project->images()->create([
                'image_url' => '/' . $relativePath,
                'alt' => $project->name,
            ]);
        }
    }
}
