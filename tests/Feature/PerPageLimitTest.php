<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Project;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PerPageLimitTest extends TestCase
{
    use RefreshDatabase;

    private function seedContent(): void
    {
        Project::create(['name' => 'Project One', 'category' => 'web', 'is_active' => true]);
        Project::create(['name' => 'Project Two', 'category' => 'web', 'is_active' => true]);
        Post::create(['title' => 'Post One', 'slug' => 'post-one', 'is_published' => true, 'published_at' => now()]);
        ContactMessage::create(['nombre' => 'Ana', 'email' => 'ana@example.com', 'mensaje' => 'Hola']);
        Testimonial::create(['client_name' => 'Client', 'content' => 'Great', 'status' => 'approved']);
    }

    public function test_projects_per_page_is_capped(): void
    {
        $this->seedContent();

        $this->actingAs(User::factory()->create())
            ->get('/dashboard/projects?per_page=100000')
            ->assertInertia(fn (Assert $page) => $page->where('projects.per_page', 50));
    }

    public function test_projects_per_page_cannot_be_below_one(): void
    {
        $this->seedContent();

        $this->actingAs(User::factory()->create())
            ->get('/dashboard/projects?per_page=0')
            ->assertInertia(fn (Assert $page) => $page->where('projects.per_page', 1));
    }

    public function test_projects_per_page_falls_back_to_the_default_when_not_numeric(): void
    {
        $this->seedContent();

        $this->actingAs(User::factory()->create())
            ->get('/dashboard/projects?per_page=abc')
            ->assertInertia(fn (Assert $page) => $page->where('projects.per_page', 10));
    }

    public function test_posts_per_page_is_capped(): void
    {
        $this->seedContent();

        $this->actingAs(User::factory()->create())
            ->get('/dashboard/posts?per_page=9999')
            ->assertInertia(fn (Assert $page) => $page->where('posts.per_page', 50));
    }

    public function test_messages_per_page_is_capped(): void
    {
        $this->seedContent();

        $this->actingAs(User::factory()->create())
            ->get('/dashboard/messages?per_page=9999')
            ->assertInertia(fn (Assert $page) => $page->where('messages.per_page', 50));
    }

    public function test_testimonials_per_page_is_capped(): void
    {
        $this->seedContent();

        $this->actingAs(User::factory()->create())
            ->get('/dashboard/testimonials?per_page=9999')
            ->assertInertia(fn (Assert $page) => $page->where('testimonials.per_page', 50));
    }

    public function test_public_blog_per_page_is_capped(): void
    {
        $this->seedContent();

        $this->get('/blog?per_page=9999')
            ->assertInertia(fn (Assert $page) => $page->where('posts.per_page', 50));
    }
}
