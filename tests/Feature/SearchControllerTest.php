<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Technology;
use App\Models\Post;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchControllerTest extends TestCase
{
    use RefreshDatabase;

    // --- Public Search Tests ---

    public function test_search_returns_empty_for_short_query(): void
    {
        $response = $this->getJson(route('api.search', ['q' => 'a']));

        $response->assertOk();
        $response->assertJson([
            'projects' => [],
            'technologies' => [],
            'posts' => [],
        ]);
    }

    public function test_search_finds_matching_projects(): void
    {
        Project::factory()->create(['name' => 'Laravel Dashboard', 'is_active' => true]);
        Project::factory()->create(['name' => 'Vue Store', 'is_active' => true]);

        $response = $this->getJson(route('api.search', ['q' => 'Laravel']));

        $response->assertOk();
        $response->assertJsonCount(1, 'projects');
    }

    public function test_search_finds_matching_technologies(): void
    {
        Technology::factory()->create(['name' => 'Vue.js', 'is_active' => true]);
        Technology::factory()->create(['name' => 'Docker', 'is_active' => true]);

        $response = $this->getJson(route('api.search', ['q' => 'Vue']));

        $response->assertOk();
        $response->assertJsonCount(1, 'technologies');
    }

    public function test_search_finds_matching_posts(): void
    {
        Post::factory()->published()->create(['title' => 'Understanding Laravel Queues']);
        Post::factory()->published()->create(['title' => 'Vue 3 Composition API']);

        $response = $this->getJson(route('api.search', ['q' => 'Laravel']));

        $response->assertOk();
        $response->assertJsonCount(1, 'posts');
    }

    public function test_search_excludes_inactive_projects(): void
    {
        Project::factory()->create(['name' => 'Active Project', 'is_active' => true]);
        Project::factory()->inactive()->create(['name' => 'Inactive Laravel Project']);

        $response = $this->getJson(route('api.search', ['q' => 'Laravel']));

        $response->assertOk();
        $response->assertJsonCount(0, 'projects');
    }

    public function test_search_excludes_inactive_technologies(): void
    {
        Technology::factory()->create(['name' => 'Vue.js', 'is_active' => true]);
        Technology::factory()->inactive()->create(['name' => 'Inactive Vue']);

        $response = $this->getJson(route('api.search', ['q' => 'Vue']));

        $response->assertOk();
        $response->assertJsonCount(1, 'technologies');
    }

    public function test_search_excludes_unpublished_posts(): void
    {
        Post::factory()->published()->create(['title' => 'Published Post']);
        Post::factory()->create(['title' => 'Draft Post about Laravel']);

        $response = $this->getJson(route('api.search', ['q' => 'Laravel']));

        $response->assertOk();
        $response->assertJsonCount(0, 'posts');
    }

    public function test_search_limits_results(): void
    {
        Project::factory()->count(15)->create(['name' => 'Test Laravel Project', 'is_active' => true]);

        $response = $this->getJson(route('api.search', ['q' => 'Laravel']));

        $response->assertOk();
        $response->assertJsonCount(10, 'projects');
    }

    // --- Dashboard Search Tests ---

    public function test_dashboard_search_requires_auth(): void
    {
        $response = $this->getJson(route('dashboard.search', ['q' => 'test']));

        $response->assertStatus(401);
    }

    public function test_dashboard_search_returns_empty_for_short_query(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->getJson(route('dashboard.search', ['q' => 'a']));

        $response->assertOk();
        $response->assertJson([
            'projects' => [],
            'technologies' => [],
            'messages' => [],
        ]);
    }

    public function test_dashboard_search_finds_projects(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Project::factory()->create(['name' => 'Test Laravel Project']);

        $response = $this->actingAs($user)->getJson(route('dashboard.search', ['q' => 'Laravel']));

        $response->assertOk();
        $response->assertJsonCount(1, 'projects');
    }

    public function test_dashboard_search_finds_messages(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        ContactMessage::factory()->create(['name' => 'John Smith', 'email' => 'john@example.com']);

        $response = $this->actingAs($user)->getJson(route('dashboard.search', ['q' => 'John']));

        $response->assertOk();
        $response->assertJsonCount(1, 'messages');
    }
}
