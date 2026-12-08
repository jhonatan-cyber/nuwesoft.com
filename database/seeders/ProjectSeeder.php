<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Technology;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProjectSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $projects = [
            [
                'data' => [
                    'name' => 'Las Muñecas de Ramón',
                    'category' => 'web',
                    'desc' => 'Sitio web institucional para nightclub exclusivo en Linares, Chile. Diseño brutalist con información sobre servicios, eventos, ubicación y sección de empleo. Alto contraste y animaciones llamativas.',
                    'icon' => 'Briefcase',
                    'project_url' => 'https://xn--lasmuecasderamon-bub.com/',
                    'is_active' => true,
                ],
                'tech' => ['Next.js', 'MySQL', 'Tailwind', 'PostCSS', 'shadcn/ui', 'React', 'TypeScript', 'Radix UI', 'Sonner', 'SweetAlert2', 'React Hook Form', 'Zod', 'TanStack Query', 'Bcryptjs', 'JWT', 'Redis'],
            ],
            [
                'data' => [
                    'name' => 'LogiTech Platform',
                    'category' => 'web',
                    'desc' => 'Plataforma de gestión logística con tracking en tiempo real, dashboard analítico e integración con APIs de transporte. Procesa miles de transacciones diarias con integridad total.',
                    'icon' => 'Truck',
                    'project_url' => null,
                    'is_active' => true,
                ],
                'tech' => ['Laravel', 'Vue.js', 'PostgreSQL', 'Redis', 'Docker', 'Tailwind'],
            ],
            [
                'data' => [
                    'name' => 'HealthData App',
                    'category' => 'mobile',
                    'desc' => 'App móvil multiplataforma para gestión de datos de salud con integración de wearables, alertas inteligentes y reportes PDF para profesionales médicos.',
                    'icon' => 'Heart',
                    'project_url' => null,
                    'is_active' => true,
                ],
                'tech' => ['Flutter', 'Firebase', 'Node.js', 'PostgreSQL', 'Docker'],
            ],
            [
                'data' => [
                    'name' => 'Cloud Migration',
                    'category' => 'cloud',
                    'desc' => 'Migración completa de infraestructura on-premise a AWS con containerización, infraestructura como código y pipeline CI/CD automatizado. Cero downtime durante la transición.',
                    'icon' => 'Cloud',
                    'project_url' => null,
                    'is_active' => true,
                ],
                'tech' => ['AWS', 'Terraform', 'Docker', 'Kubernetes', 'GitHub Actions'],
            ],
            [
                'data' => [
                    'name' => 'Fintech Automation',
                    'category' => 'automation',
                    'desc' => 'Sistema de automatización para fintech con conciliación bancaria autónoma, clasificación inteligente de tickets con IA y alertas proactivas en Slack.',
                    'icon' => 'Zap',
                    'project_url' => null,
                    'is_active' => true,
                ],
                'tech' => ['n8n', 'Python', 'PostgreSQL', 'Redis', 'AWS'],
            ],
            [
                'data' => [
                    'name' => 'EduPlatform',
                    'category' => 'web',
                    'desc' => 'Plataforma educativa con cursos en vivo, sistema de evaluaciones, certificados digitales y panel de progreso para estudiantes y docentes.',
                    'icon' => 'GraduationCap',
                    'project_url' => null,
                    'is_active' => true,
                ],
                'tech' => ['Laravel', 'Vue 3', 'PostgreSQL', 'WebSockets', 'Redis', 'Docker', 'Tailwind'],
            ],
            [
                'data' => [
                    'name' => 'RetailPOS',
                    'category' => 'mobile',
                    'desc' => 'App de punto de venta para tiendas minoristas con inventario en tiempo real, reportes de ventas, integración con impresoras térmicas y modo offline.',
                    'icon' => 'ShoppingCart',
                    'project_url' => null,
                    'is_active' => true,
                ],
                'tech' => ['Flutter', 'Supabase', 'PostgreSQL', 'Tailwind'],
            ],
            [
                'data' => [
                    'name' => 'Nuwesoft Internal Tools',
                    'category' => 'automation',
                    'desc' => 'Suite de herramientas internas: CRM ligero, sistema de facturación, dashboard de métricas y automatización de reportes semanales para el equipo.',
                    'icon' => 'Wrench',
                    'project_url' => null,
                    'is_active' => true,
                ],
                'tech' => ['Laravel', 'Inertia.js', 'Vue 3', 'PostgreSQL', 'Redis', 'Docker', 'Tailwind'],
            ],
        ];

        $project1 = $this->upsertProject([
            'name' => 'Las Muñecas de Ramón',
            'category' => 'web',
            'desc' => 'Sitio web institucional para nightclub exclusivo en Linares, Chile. Incluye información sobre servicios, eventos, ubicación y sección de empleo.',
            'icon' => 'Briefcase',
            'project_url' => 'https://xn--lasmuecasderamon-bub.com/',
            'is_active' => true,
        ]);
        $this->syncTech($project1, $stack1);

        // Project 2: LogiTech Platform
        $stack2 = ['Laravel', 'Vue.js', 'PostgreSQL', 'Redis', 'Docker', 'Tailwind'];

        $project2 = $this->upsertProject([
            'name' => 'LogiTech Platform',
            'category' => 'web',
            'desc' => 'Plataforma de gestión logística con tracking en tiempo real, dashboard analítico e integración con APIs de transporte.',
            'icon' => 'Truck',
            'project_url' => null,
            'is_active' => true,
        ]);
        $this->syncTech($project2, $stack2);

        // Project 3: HealthData App
        $stack3 = ['Flutter', 'Firebase', 'Node.js', 'PostgreSQL', 'Docker'];

        $project3 = $this->upsertProject([
            'name' => 'HealthData App',
            'category' => 'mobile',
            'desc' => 'App móvil multiplataforma para gestión de datos de salud con integración de wearables y alertas inteligentes.',
            'icon' => 'Heart',
            'project_url' => null,
            'is_active' => true,
        ]);
        $this->syncTech($project3, $stack3);

        // Project 4: Cloud Migration
        $stack4 = ['AWS', 'Terraform', 'Docker', 'Kubernetes', 'GitHub Actions'];

        $project4 = $this->upsertProject([
            'name' => 'Cloud Migration',
            'category' => 'cloud',
            'desc' => 'Migración de infraestructura on-premise a AWS con containerización, IaC y pipeline CI/CD automatizado.',
            'icon' => 'Cloud',
            'project_url' => null,
            'is_active' => true,
        ]);
        $this->syncTech($project4, $stack4);

        // Project 5: Fintech Automation
        $stack5 = ['n8n', 'Python', 'PostgreSQL', 'Redis', 'AWS'];

        $project5 = $this->upsertProject([
            'name' => 'Fintech Automation',
            'category' => 'automation',
            'desc' => 'Sistema de automatización para fintech con conciliación bancaria, clasificación inteligente de tickets y alertas proactivas.',
            'icon' => 'Zap',
            'project_url' => null,
            'is_active' => true,
        ]);
        $this->syncTech($project5, $stack5);
    }

    private function syncTech(Project $project, array $stack): void
    {
        $matchingTechIds = Technology::whereIn('name', $stack)->pluck('id')->toArray();
        if (! empty($matchingTechIds)) {
            $project->technologies()->sync($matchingTechIds);
        }
    }

    /**
     * Seed projects idempotently even when model events are disabled.
     *
     * DatabaseSeeder uses WithoutModelEvents, so the ProjectObserver cannot
     * generate the route slug for us. Persist it explicitly and use it as the
     * stable key to prevent duplicate projects on subsequent seed runs.
     */
    private function upsertProject(array $attributes): Project
    {
        $slug = Str::slug($attributes['name']);

        return Project::updateOrCreate(
            ['slug' => $slug],
            [...$attributes, 'slug' => $slug],
        );
    }
}
