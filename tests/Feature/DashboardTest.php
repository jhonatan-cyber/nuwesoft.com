<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_does_not_expose_fabricated_posthog_stats(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->missing('posthog_stats')
            );
    }

    public function test_dashboard_counters_reflect_stored_data(): void
    {
        Project::create(['name' => 'Active One', 'category' => 'web', 'is_active' => true]);
        Project::create(['name' => 'Active Two', 'category' => 'web', 'is_active' => true]);
        Project::create(['name' => 'Hidden', 'category' => 'cloud', 'is_active' => false]);
        Post::create(['title' => 'Draft', 'slug' => 'draft', 'is_published' => false]);

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.active_projects', 2)
                ->where('stats.total_projects', 3)
                ->where('stats.total_posts', 1)
                ->where('stats.published_posts', 0)
            );
    }
}
