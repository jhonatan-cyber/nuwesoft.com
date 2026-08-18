<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    // --- Authentication Tests ---

    public function test_unauthenticated_user_cannot_access_projects_index(): void
    {
        $response = $this->get(route('projects.index'));

        $response->assertRedirect();
    }

    public function test_authenticated_user_can_access_projects_index(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('projects.index'));

        $response->assertOk();
    }

    public function test_unauthenticated_user_cannot_create_project(): void
    {
        $response = $this->post(route('projects.store'), [
            'name' => 'Test Project',
            'category' => 'web',
        ]);

        $response->assertRedirect();
    }

    // --- Store Tests ---

    public function test_authenticated_user_can_create_project(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('projects.store'), [
            'name' => 'New Project',
            'category' => 'web',
            'stack' => ['Vue', 'Laravel'],
            'desc' => 'A test project',
            'icon' => 'Rocket',
            'project_url' => 'https://example.com',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('projects', [
            'name' => 'New Project',
            'category' => 'web',
            'is_active' => true,
        ]);
    }

    public function test_project_requires_name(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('projects.store'), [
            'category' => 'web',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_project_requires_category(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('projects.store'), [
            'name' => 'Test Project',
        ]);

        $response->assertSessionHasErrors('category');
    }

    public function test_project_name_must_not_exceed_255_characters(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('projects.store'), [
            'name' => str_repeat('a', 256),
            'category' => 'web',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_project_stack_must_be_array_if_provided(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('projects.store'), [
            'name' => 'Test Project',
            'category' => 'web',
            'stack' => 'not-an-array',
        ]);

        $response->assertSessionHasErrors('stack');
    }

    // --- Update Tests ---

    public function test_authenticated_user_can_update_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->put(route('projects.update', $project->id), [
            'name' => 'Updated Project',
            'category' => 'mobile',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Updated Project',
            'category' => 'mobile',
        ]);
    }

    public function test_update_requires_name(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->put(route('projects.update', $project->id), [
            'category' => 'web',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_update_requires_category(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->put(route('projects.update', $project->id), [
            'name' => 'Test',
        ]);

        $response->assertSessionHasErrors('category');
    }

    // --- Destroy Tests ---

    public function test_authenticated_user_can_delete_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->delete(route('projects.destroy', $project->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_unauthenticated_user_cannot_delete_project(): void
    {
        $project = Project::factory()->create();

        $response = $this->delete(route('projects.destroy', $project->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    // --- Technology Sync Tests ---

    public function test_project_can_be_created_with_technologies(): void
    {
        $user = User::factory()->create();
        $technology = Technology::factory()->create();

        $response = $this->actingAs($user)->post(route('projects.store'), [
            'name' => 'Project with Tech',
            'category' => 'web',
            'technologies' => [$technology->id],
        ]);

        $response->assertRedirect();
        $project = Project::where('name', 'Project with Tech')->first();
        $this->assertTrue($project->technologies->contains($technology));
    }

    public function test_project_technologies_can_be_updated(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $tech1 = Technology::factory()->create();
        $tech2 = Technology::factory()->create();

        $project->technologies()->attach($tech1);

        $response = $this->actingAs($user)->put(route('projects.update', $project->id), [
            'name' => $project->name,
            'category' => $project->category,
            'technologies' => [$tech2->id],
        ]);

        $response->assertRedirect();
        $project->refresh();
        $this->assertTrue($project->technologies->contains($tech2));
        $this->assertFalse($project->technologies->contains($tech1));
    }

    // --- Public Index Test ---

    public function test_public_api_returns_active_projects(): void
    {
        Project::factory()->create(['is_active' => true]);
        Project::factory()->inactive()->create();

        $response = $this->getJson(route('portafolio.data'));

        $response->assertOk();
        $response->assertJsonCount(1);
    }
}
