<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        $posts = [
            [
                'title' => 'Building Scalable APIs with Laravel and Vue.js',
                'slug' => 'building-scalable-apis-laravel-vue',
                'excerpt' => 'A deep dive into architecting full-stack applications that handle thousands of concurrent users with Laravel as backend and Vue.js for the frontend.',
                'content' => '<h2>THE ARCHITECTURE</h2><p>When building modern web applications, the choice of architecture determines your success. Laravel provides a robust backend with elegant syntax, while Vue.js delivers reactive, component-driven interfaces.</p><h2>API DESIGN PRINCIPLES</h2><p>RESTful API design is not just about HTTP verbs. It\'s about creating intuitive contracts between your frontend and backend that scale gracefully.</p><h3>Key Strategies</h3><ul><li>Use resource controllers for clean endpoints</li><li>Implement API versioning from day one</li><li>Cache expensive queries with Redis</li><li>Use form request validation classes</li></ul><blockquote>The best API is one that disappears. Your frontend team should never think about HTTP.</blockquote><h2>FRONTEND INTEGRATION</h2><p>Vue.js with Inertia.js eliminates the need for a separate SPA architecture. You get the interactivity of JavaScript with the simplicity of server-rendered pages.</p><pre><code>// Laravel API endpoint\nRoute::apiResource(\'projects\', ProjectController::class);</code></pre><p>This approach reduces complexity while maintaining full-stack type safety.</p>',
                'category' => 'engineering',
                'is_published' => true,
                'is_featured' => true,
                'views_count' => 1247,
            ],
            [
                'title' => 'Docker Compose for Laravel Development',
                'slug' => 'docker-compose-laravel-development',
                'excerpt' => 'Stop the "works on my machine" problem. Set up a reproducible development environment with Docker Compose, PHP-FPM, Nginx, and PostgreSQL.',
                'content' => '<h2>WHY DOCKER?</h2><p>Every developer has experienced environment inconsistency. Docker Compose eliminates this by containerizing your entire stack.</p><h2>THE SETUP</h2><p>A typical Laravel Docker setup needs: Nginx as reverse proxy, PHP-FPM for processing, PostgreSQL for data, and Redis for caching.</p><h3>docker-compose.yml Structure</h3><pre><code>services:\n  app:\n    build: ./docker/php\n    volumes:\n      - .:/var/www\n  nginx:\n    image: nginx:alpine\n    ports:\n      - "8080:80"\n  postgres:\n    image: postgres:16\n    environment:\n      POSTGRES_DB: nuwesoft</code></pre><p>With this setup, any new developer can run <code>docker compose up</code> and have a working environment in minutes.</p><h2>BEST PRACTICES</h2><ul><li>Use multi-stage builds for smaller images</li><li>Mount vendor as a named volume for performance</li><li>Use .env for environment-specific configuration</li><li>Include health checks for dependent services</li></ul>',
                'category' => 'tutorial',
                'is_published' => true,
                'is_featured' => false,
                'views_count' => 892,
            ],
            [
                'title' => 'Real-Time Features with Laravel Broadcasting',
                'slug' => 'real-time-features-laravel-broadcasting',
                'excerpt' => 'Add live notifications, activity feeds, and real-time dashboards using Laravel Broadcasting with WebSockets.',
                'content' => '<h2>THE REAL-TIME REVOLUTION</h2><p>Users expect instant feedback. Real-time features transform static dashboards into living, breathing interfaces.</p><h2>BROADCASTING ARCHITECTURE</h2><p>Laravel Broadcasting provides a clean API for sending events over WebSockets. Events are defined in PHP and consumed by Vue.js components.</p><h3>Event Definition</h3><pre><code>class NewMessage implements ShouldBroadcast\n{\n    use Dispatchable, InteractsWithSockets;\n    \n    public function broadcastOn(): array\n    {\n        return [new PrivateChannel(\'messages\')];\n    }\n}</code></pre><h2>FRONTEND CONSUMPTION</h2><p>Vue.js components can subscribe to channels and react to events in real-time, creating seamless user experiences.</p><blockquote>Real-time is not a feature. It is an expectation.</blockquote>',
                'category' => 'engineering',
                'is_published' => true,
                'is_featured' => true,
                'views_count' => 634,
            ],
            [
                'title' => 'Performance Optimization: From Slow to Lightning Fast',
                'slug' => 'performance-optimization-guide',
                'excerpt' => 'Practical techniques to make your Laravel application 10x faster: query optimization, caching strategies, and frontend asset optimization.',
                'content' => '<h2>MEASURING PERFORMANCE</h2><p>Before optimizing, measure. Use Laravel Telescope and browser dev tools to identify bottlenecks.</p><h2>DATABASE OPTIMIZATION</h2><p>The most common performance killer is N+1 queries. Eager loading solves this elegantly.</p><pre><code>// Bad: N+1 queries\n$projects = Project::all();\nforeach ($projects as $project) {\n    echo $project->technologies->count();\n}\n\n// Good: 1 query with eager loading\n$projects = Project::with(\'technologies\')->get();</code></pre><h2>CACHING STRATEGIES</h2><ul><li>Cache expensive queries with Redis</li><li>Use route caching in production</li><li>Implement HTTP cache headers</li><li>Cache config with artisan config:cache</li></ul><h2>FRONTEND OPTIMIZATION</h2><p>Code splitting, lazy loading, and optimized images can reduce initial load by 60%.</p>',
                'category' => 'tutorial',
                'is_published' => true,
                'is_featured' => false,
                'views_count' => 1089,
            ],
            [
                'title' => 'Securing Your Laravel API: The Complete Guide',
                'slug' => 'securing-laravel-api-complete-guide',
                'excerpt' => 'From authentication to rate limiting, CORS to CSP headers — everything you need to lock down your API.',
                'content' => '<h2>SECURITY IS NOT OPTIONAL</h2><p>Every endpoint is a potential attack vector. Security must be layered, not bolted on.</p><h2>AUTHENTICATION LAYERS</h2><ul><li>Sanctum for SPA authentication</li><li>Passport for OAuth2 APIs</li><li>JWT for mobile apps</li></ul><h2>RATE LIMITING</h2><pre><code>Route::middleware(\'throttle:60,1\')->group(function () {\n    Route::post(\'/contact\', ContactController::class);\n});</code></pre><h2>INPUT VALIDATION</h2><p>Never trust user input. Validate everything server-side, even if the frontend validates too.</p><blockquote>Security is not a feature. It is a requirement.</blockquote>',
                'category' => 'case-study',
                'is_published' => true,
                'is_featured' => false,
                'views_count' => 756,
            ],
        ];

        foreach ($posts as $post) {
            Post::updateOrCreate(
                ['slug' => $post['slug']],
                $post
            );
        }
    }
}
