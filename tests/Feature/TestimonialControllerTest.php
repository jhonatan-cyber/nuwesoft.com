<?php

namespace Tests\Feature;

use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestimonialControllerTest extends TestCase
{
    use RefreshDatabase;

    // --- Authentication Tests ---

    public function test_unauthenticated_user_cannot_access_testimonials(): void
    {
        $response = $this->get(route('testimonials.index'));

        $response->assertRedirect();
    }

    public function test_authenticated_user_can_access_testimonials(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('testimonials.index'));

        $response->assertOk();
    }

    public function test_unauthenticated_user_cannot_create_testimonial(): void
    {
        $response = $this->post(route('testimonials.store'), [
            'author_name' => 'John',
            'content' => 'Great work!',
            'rating' => 5,
        ]);

        $response->assertRedirect();
    }

    // --- Store Tests ---

    public function test_authenticated_user_can_create_testimonial(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('testimonials.store'), [
            'author_name' => 'Jane Smith',
            'author_role' => 'CTO',
            'author_company' => 'Tech Corp',
            'content' => 'Excellent engineering team!',
            'rating' => 5,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('testimonials', [
            'author_name' => 'Jane Smith',
            'rating' => 5,
        ]);
    }

    public function test_testimonial_requires_author_name(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('testimonials.store'), [
            'content' => 'Great work!',
            'rating' => 5,
        ]);

        $response->assertSessionHasErrors('author_name');
    }

    public function test_testimonial_requires_content(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('testimonials.store'), [
            'author_name' => 'John',
            'rating' => 5,
        ]);

        $response->assertSessionHasErrors('content');
    }

    public function test_testimonial_requires_rating(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('testimonials.store'), [
            'author_name' => 'John',
            'content' => 'Great work!',
        ]);

        $response->assertSessionHasErrors('rating');
    }

    public function test_testimonial_rating_must_be_between_1_and_5(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('testimonials.store'), [
            'author_name' => 'John',
            'content' => 'Great work!',
            'rating' => 6,
        ]);

        $response->assertSessionHasErrors('rating');
    }

    public function test_testimonial_rating_zero_is_invalid(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('testimonials.store'), [
            'author_name' => 'John',
            'content' => 'Great work!',
            'rating' => 0,
        ]);

        $response->assertSessionHasErrors('rating');
    }

    public function test_testimonial_content_must_not_exceed_2000_characters(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('testimonials.store'), [
            'author_name' => 'John',
            'content' => str_repeat('a', 2001),
            'rating' => 5,
        ]);

        $response->assertSessionHasErrors('content');
    }

    public function test_testimonial_defaults_to_active(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('testimonials.store'), [
            'author_name' => 'John',
            'content' => 'Great work!',
            'rating' => 5,
        ]);

        $this->assertDatabaseHas('testimonials', [
            'author_name' => 'John',
            'is_active' => true,
        ]);
    }

    // --- Update Tests ---

    public function test_authenticated_user_can_update_testimonial(): void
    {
        $user = User::factory()->create();
        $testimonial = Testimonial::factory()->create();

        $response = $this->actingAs($user)->put(route('testimonials.update', $testimonial->id), [
            'author_name' => 'Updated Name',
            'content' => 'Updated content',
            'rating' => 4,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('testimonials', [
            'id' => $testimonial->id,
            'author_name' => 'Updated Name',
        ]);
    }

    public function test_update_requires_author_name(): void
    {
        $user = User::factory()->create();
        $testimonial = Testimonial::factory()->create();

        $response = $this->actingAs($user)->put(route('testimonials.update', $testimonial->id), [
            'content' => 'Content',
            'rating' => 5,
        ]);

        $response->assertSessionHasErrors('author_name');
    }

    // --- Destroy Tests ---

    public function test_authenticated_user_can_delete_testimonial(): void
    {
        $user = User::factory()->create();
        $testimonial = Testimonial::factory()->create();

        $response = $this->actingAs($user)->delete(route('testimonials.destroy', $testimonial->id));

        $response->assertRedirect();
        $this->assertSoftDeleted('testimonials', ['id' => $testimonial->id]);
    }

    public function test_unauthenticated_user_cannot_delete_testimonial(): void
    {
        $testimonial = Testimonial::factory()->create();

        $response = $this->delete(route('testimonials.destroy', $testimonial->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('testimonials', ['id' => $testimonial->id]);
    }

    // --- Public API Tests ---

    public function test_public_api_returns_only_active_testimonials(): void
    {
        Testimonial::factory()->create(['is_active' => true]);
        Testimonial::factory()->inactive()->create();

        $response = $this->getJson(route('api.testimonials'));

        $response->assertOk();
        $response->assertJsonCount(1);
    }
}
