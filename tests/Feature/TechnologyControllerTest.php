<?php

namespace Tests\Feature;

use App\Models\Technology;
use App\Models\User;
use App\Services\CloudinaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TechnologyControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Bind a mock CloudinaryService so the controller can be instantiated
        $this->mock(CloudinaryService::class, function ($mock) {
            $mock->shouldReceive('upload')->andReturn([
                'secure_url' => 'https://res.cloudinary.com/test/image/upload/test.png',
                'public_id' => 'technologies/test',
            ]);
            $mock->shouldReceive('delete')->andReturnNull();
        });
    }

    // --- Authentication Tests ---

    public function test_unauthenticated_user_cannot_access_technologies_index(): void
    {
        $response = $this->get(route('technologies.index'));

        $response->assertRedirect();
    }

    public function test_authenticated_user_can_access_technologies_index(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('technologies.index'));

        $response->assertOk();
    }

    public function test_unauthenticated_user_cannot_create_technology(): void
    {
        $response = $this->post(route('technologies.store'), [
            'name' => 'Test Tech',
            'category' => 'frontend',
            'is_active' => true,
        ]);

        $response->assertRedirect();
    }

    // --- Store Tests ---

    public function test_authenticated_user_can_create_technology(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('technologies.store'), [
            'name' => 'Vue.js',
            'category' => 'frontend',
            'is_active' => true,
            'invert_dark' => false,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('technologies', [
            'name' => 'Vue.js',
            'category' => 'frontend',
            'is_active' => true,
        ]);
    }

    public function test_technology_requires_name(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('technologies.store'), [
            'category' => 'frontend',
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_technology_requires_category(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('technologies.store'), [
            'name' => 'Test Tech',
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('category');
    }

    public function test_technology_requires_is_active(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('technologies.store'), [
            'name' => 'Test Tech',
            'category' => 'frontend',
        ]);

        $response->assertSessionHasErrors('is_active');
    }

    public function test_technology_name_must_not_exceed_255_characters(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('technologies.store'), [
            'name' => str_repeat('a', 256),
            'category' => 'frontend',
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_technology_category_must_not_exceed_255_characters(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('technologies.store'), [
            'name' => 'Test Tech',
            'category' => str_repeat('a', 256),
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('category');
    }

    // --- Update Tests ---

    public function test_authenticated_user_can_update_technology(): void
    {
        $user = User::factory()->create();
        $technology = Technology::factory()->create();

        $response = $this->actingAs($user)->put(route('technologies.update', $technology->id), [
            'name' => 'Updated Tech',
            'category' => 'backend',
            'is_active' => false,
            'invert_dark' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('technologies', [
            'id' => $technology->id,
            'name' => 'Updated Tech',
            'category' => 'backend',
            'is_active' => false,
        ]);
    }

    public function test_update_requires_name(): void
    {
        $user = User::factory()->create();
        $technology = Technology::factory()->create();

        $response = $this->actingAs($user)->put(route('technologies.update', $technology->id), [
            'category' => 'frontend',
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_update_requires_category(): void
    {
        $user = User::factory()->create();
        $technology = Technology::factory()->create();

        $response = $this->actingAs($user)->put(route('technologies.update', $technology->id), [
            'name' => 'Test',
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('category');
    }

    public function test_update_requires_is_active(): void
    {
        $user = User::factory()->create();
        $technology = Technology::factory()->create();

        $response = $this->actingAs($user)->put(route('technologies.update', $technology->id), [
            'name' => 'Test',
            'category' => 'frontend',
        ]);

        $response->assertSessionHasErrors('is_active');
    }

    // --- Destroy Tests ---

    public function test_authenticated_user_can_delete_technology(): void
    {
        $user = User::factory()->create();
        $technology = Technology::factory()->create();

        $response = $this->actingAs($user)->delete(route('technologies.destroy', $technology->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('technologies', ['id' => $technology->id]);
    }

    public function test_unauthenticated_user_cannot_delete_technology(): void
    {
        $technology = Technology::factory()->create();

        $response = $this->delete(route('technologies.destroy', $technology->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('technologies', ['id' => $technology->id]);
    }

    // --- Pagination Tests ---

    public function test_index_paginates_technologies(): void
    {
        $user = User::factory()->create();
        Technology::factory()->count(30)->create();

        $response = $this->actingAs($user)->get(route('technologies.index', ['per_page' => 10]));

        $response->assertOk();
    }
}
