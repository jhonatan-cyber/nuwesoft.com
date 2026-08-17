<?php

namespace Tests\Feature;

use App\Models\Technology;
use App\Models\User;
use App\Services\CloudinaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TechnologyTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create());
    }

    public function test_store_uploads_logo_and_persists_public_id(): void
    {
        $this->actingAsAdmin();

        $this->mock(CloudinaryService::class, function ($mock) {
            $mock->shouldReceive('upload')
                ->once()
                ->andReturn([
                    'public_id' => 'technologies/logo-abc123',
                    'secure_url' => 'https://res.cloudinary.com/nuwesoft/image/upload/technologies/logo-abc123.png',
                ]);
        });

        $this->post('/dashboard/technologies', [
            'name' => 'Laravel',
            'category' => 'backend',
            'is_active' => '1',
            'logo' => UploadedFile::fake()->create('logo.png', 100),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('technologies', [
            'name' => 'Laravel',
            'public_id' => 'technologies/logo-abc123',
            'logo_url' => 'https://res.cloudinary.com/nuwesoft/image/upload/technologies/logo-abc123.png',
        ]);
    }

    public function test_destroy_deletes_the_logo_from_cloudinary(): void
    {
        $this->actingAsAdmin();

        $technology = Technology::factory()->create([
            'public_id' => 'technologies/logo-xyz',
            'logo_url' => 'https://res.cloudinary.com/nuwesoft/image/upload/technologies/logo-xyz.png',
        ]);

        $this->mock(CloudinaryService::class, function ($mock) {
            $mock->shouldReceive('delete')->once()->with('technologies/logo-xyz');
        });

        $this->delete("/dashboard/technologies/{$technology->id}");

        $this->assertDatabaseMissing('technologies', ['id' => $technology->id]);
    }

    public function test_destroy_skips_cloudinary_for_external_logos(): void
    {
        $this->actingAsAdmin();

        $technology = Technology::factory()->create([
            'public_id' => null,
            'logo_url' => 'https://vectorlogo.zone/logos/laravel.svg',
        ]);

        $this->mock(CloudinaryService::class, function ($mock) {
            $mock->shouldNotReceive('delete');
        });

        $this->delete("/dashboard/technologies/{$technology->id}");

        $this->assertDatabaseMissing('technologies', ['id' => $technology->id]);
    }

    public function test_update_with_new_logo_deletes_the_old_public_id(): void
    {
        $this->actingAsAdmin();

        $technology = Technology::factory()->create([
            'public_id' => 'technologies/logo-viejo',
            'logo_url' => 'https://res.cloudinary.com/nuwesoft/image/upload/technologies/logo-viejo.png',
        ]);

        $this->mock(CloudinaryService::class, function ($mock) {
            $mock->shouldReceive('upload')->once()->andReturn([
                'public_id' => 'technologies/logo-nuevo',
                'secure_url' => 'https://res.cloudinary.com/nuwesoft/image/upload/technologies/logo-nuevo.png',
            ]);
            $mock->shouldReceive('delete')->once()->with('technologies/logo-viejo');
        });

        $this->put("/dashboard/technologies/{$technology->id}", [
            'name' => 'Laravel',
            'category' => 'backend',
            'is_active' => '1',
            'logo' => UploadedFile::fake()->create('logo.png', 100),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('technologies', [
            'id' => $technology->id,
            'public_id' => 'technologies/logo-nuevo',
            'logo_url' => 'https://res.cloudinary.com/nuwesoft/image/upload/technologies/logo-nuevo.png',
        ]);
    }
}
