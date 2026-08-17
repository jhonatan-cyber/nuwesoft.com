<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_page_renders_with_technologies(): void
    {
        $user = User::factory()->create();
        Technology::factory()->create(['name' => 'Laravel', 'is_active' => true]);

        $response = $this->actingAs($user)->get('/dashboard/projects/create');

        $response->assertOk();
    }

    public function test_edit_page_renders(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->get("/dashboard/projects/{$project->id}/edit");

        $response->assertOk();
    }

    public function test_project_can_be_created_with_json_stack_and_inactive(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/dashboard/projects', [
            'name' => 'Mi Proyecto',
            'category' => 'web',
            'stack' => '["Next.js","MySQL","Redis"]',
            'desc' => 'Descripcion del proyecto',
            'icon' => 'Briefcase',
            'project_url' => 'https://example.com',
            'is_active' => '0',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('projects.index'));

        $project = Project::first();
        $this->assertSame('Mi Proyecto', $project->name);
        $this->assertSame(['Next.js', 'MySQL', 'Redis'], $project->stack);
        $this->assertFalse($project->is_active);
    }

    public function test_project_can_be_updated_with_inactive_flag_and_new_stack(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create([
            'name' => 'Original',
            'stack' => ['PHP'],
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->put("/dashboard/projects/{$project->id}", [
            'name' => 'Actualizado',
            'category' => 'mobile',
            'stack' => '["Vue","Laravel"]',
            'desc' => 'Nueva descripcion',
            'icon' => 'Smartphone',
            'project_url' => '',
            'is_active' => '0',
        ]);

        $response->assertSessionHasNoErrors();

        $project->refresh();
        $this->assertSame('Actualizado', $project->name);
        $this->assertSame(['Vue', 'Laravel'], $project->stack);
        $this->assertFalse($project->is_active);
    }
}
