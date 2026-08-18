<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'category' => fake()->randomElement(['web', 'mobile', 'design', 'other']),
            'stack' => [fake()->randomElement(['Vue', 'React', 'Laravel', 'Node.js'])],
            'desc' => fake()->sentence(),
            'icon' => 'Briefcase',
            'image_url' => null,
            'project_url' => fake()->url(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
