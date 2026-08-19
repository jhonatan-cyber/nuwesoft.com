<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostControllerTest extends TestCase
{
    use RefreshDatabase;

    // --- Authentication Tests ---

    public function test_unauthenticated_user_cannot_access_posts_index(): void
    {
        $response = $this->get(route('posts.index'));

        $response->assertRedirect();
    }

    public function test_authenticated_user_can_access_posts_index(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('posts.index'));

        $response->assertOk();
    }

    public function test_unauthenticated_user_cannot_create_post(): void
    {
        $response = $this->post(route('posts.store'), [
            'title' => 'Test Post',
            'content' => 'Test content',
            'category' => 'general',
        ]);

        $response->assertRedirect();
    }

    // --- Store Tests ---

    public function test_authenticated_user_can_create_post(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'New Blog Post',
            'content' => '<p>Post content here</p>',
            'category' => 'engineering',
            'excerpt' => 'A brief summary',
            'is_published' => true,
            'is_featured' => false,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('posts', [
            'title' => 'New Blog Post',
            'category' => 'engineering',
            'is_published' => true,
        ]);
    }

    public function test_post_requires_title(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('posts.store'), [
            'content' => 'Content',
            'category' => 'general',
        ]);

        $response->assertSessionHasErrors('title');
    }

    public function test_post_requires_content(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Test Post',
            'category' => 'general',
        ]);

        $response->assertSessionHasErrors('content');
    }

    public function test_post_requires_category(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Test Post',
            'content' => 'Content',
        ]);

        $response->assertSessionHasErrors('category');
    }

    public function test_post_title_must_not_exceed_255_characters(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('posts.store'), [
            'title' => str_repeat('a', 256),
            'content' => 'Content',
            'category' => 'general',
        ]);

        $response->assertSessionHasErrors('title');
    }

    public function test_post_excerpt_must_not_exceed_500_characters(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Test Post',
            'content' => 'Content',
            'category' => 'general',
            'excerpt' => str_repeat('a', 501),
        ]);

        $response->assertSessionHasErrors('excerpt');
    }

    public function test_post_defaults_to_unpublished(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Draft Post',
            'content' => 'Content',
            'category' => 'general',
        ]);

        $this->assertDatabaseHas('posts', [
            'title' => 'Draft Post',
            'is_published' => false,
        ]);
    }

    public function test_slug_is_auto_generated_from_title(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'My Awesome Blog Post',
            'content' => 'Content',
            'category' => 'general',
        ]);

        $this->assertDatabaseHas('posts', [
            'title' => 'My Awesome Blog Post',
            'slug' => 'my-awesome-blog-post',
        ]);
    }

    // --- Update Tests ---

    public function test_authenticated_user_can_update_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $response = $this->actingAs($user)->put(route('posts.update', $post->id), [
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'category' => 'tutorial',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated Title',
            'category' => 'tutorial',
        ]);
    }

    public function test_update_requires_title(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $response = $this->actingAs($user)->put(route('posts.update', $post->id), [
            'content' => 'Content',
            'category' => 'general',
        ]);

        $response->assertSessionHasErrors('title');
    }

    public function test_slug_updates_when_title_changes(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['title' => 'Old Title', 'slug' => 'old-title']);

        $this->actingAs($user)->put(route('posts.update', $post->id), [
            'title' => 'Brand New Title',
            'content' => $post->content,
            'category' => $post->category,
        ]);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'slug' => 'brand-new-title',
        ]);
    }

    // --- Destroy Tests ---

    public function test_authenticated_user_can_delete_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $response = $this->actingAs($user)->delete(route('posts.destroy', $post->id));

        $response->assertRedirect();
        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    }

    public function test_unauthenticated_user_cannot_delete_post(): void
    {
        $post = Post::factory()->create();

        $response = $this->delete(route('posts.destroy', $post->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }

    // --- Public Routes Tests ---

    public function test_public_blog_index_returns_published_posts(): void
    {
        Post::factory()->create(['is_published' => true]);
        Post::factory()->create(['is_published' => false]);

        $response = $this->getJson(route('api.posts'));

        $response->assertOk();
        $response->assertJsonCount(1);
    }

    public function test_published_post_can_be_viewed_publicly(): void
    {
        $post = Post::factory()->create(['is_published' => true, 'slug' => 'public-post']);

        $response = $this->get(route('blog.show', 'public-post'));

        $response->assertOk();
    }

    public function test_unpublished_post_returns_404_for_guests(): void
    {
        $post = Post::factory()->create(['is_published' => false, 'slug' => 'draft-post']);

        $response = $this->get(route('blog.show', 'draft-post'));

        $response->assertNotFound();
    }
}
