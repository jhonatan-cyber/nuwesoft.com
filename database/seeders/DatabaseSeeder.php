<?php

namespace Database\Seeders;

use App\Services\EntityCacheManager;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            TechnologySeeder::class,
            ProjectSeeder::class,
            ProjectImageSeeder::class,
            PostSeeder::class,
            TestimonialSeeder::class,
        ]);

        // Seeding runs with model events disabled, so the observers that flush
        // cached public pages never fire. Flush the registered keys (see
        // AppServiceProvider) so the seeded data is visible right away.
        EntityCacheManager::flushEntities(['project', 'technology', 'testimonial']);
    }
}
