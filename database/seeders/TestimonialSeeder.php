<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class TestimonialSeeder extends Seeder
{
    public function run(): void
    {
        $testimonials = [
            [
                'author_name' => 'Carlos Mendoza',
                'author_role' => 'CTO',
                'author_company' => 'TechVentures LATAM',
                'content' => 'NUWESOFT delivered our platform 3 weeks ahead of schedule. The architecture they built handles 50K daily users without breaking a sweat.',
                'rating' => 5,
                'is_active' => true,
            ],
            [
                'author_name' => 'Maria González',
                'author_role' => 'Product Manager',
                'author_company' => 'StartupChile',
                'content' => 'Their engineering discipline is unmatched. Clean code, proper documentation, and proactive communication throughout the project.',
                'rating' => 5,
                'is_active' => true,
            ],
            [
                'author_name' => 'Andrés Reyes',
                'author_role' => 'Founder',
                'author_company' => 'DigitalFirst',
                'content' => 'We migrated our legacy system to a modern stack with zero downtime. NUWESOFT made the impossible look easy.',
                'rating' => 5,
                'is_active' => true,
            ],
            [
                'author_name' => 'Laura Vega',
                'author_role' => 'Engineering Lead',
                'author_company' => 'CloudBase',
                'content' => 'The DevOps automation they implemented reduced our deployment time from 45 minutes to 3 minutes. Game changer.',
                'rating' => 4,
                'is_active' => true,
            ],
            [
                'author_name' => 'Roberto Silva',
                'author_role' => 'CEO',
                'author_company' => 'FinTech Solutions',
                'content' => 'Security was our top concern and NUWESOFT exceeded every expectation. Their security-first approach gave us peace of mind.',
                'rating' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($testimonials as $testimonial) {
            Testimonial::create($testimonial);
        }
    }
}
