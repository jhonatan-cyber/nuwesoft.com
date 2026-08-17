<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'category' => 'web',
            'stack' => ['Laravel', 'Vue'],
            'desc' => fake()->sentence(),
            'icon' => 'Briefcase',
            'image_url' => null,
            'project_url' => null,
            'is_active' => true,
        ];
    }
}
