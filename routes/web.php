<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TechnologyController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\AnalyticsController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Sitemap
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Public search API
Route::get('/api/search', [SearchController::class, 'search'])->name('api.search');

// Public API
Route::get('/api/portafolio', [ProjectController::class, 'publicIndex'])->name('portafolio.data');
Route::get('/api/testimonials', [TestimonialController::class, 'publicIndex'])->name('api.testimonials');
Route::get('/api/posts', [PostController::class, 'publicIndex'])->name('api.posts');

Route::get('/', function () {
    $testimonials = \App\Models\Testimonial::active()->limit(6)->get();
    return Inertia::render('Welcome', [
        'testimonials' => $testimonials,
    ]);
});

Route::get('/servicios', function () {
    return Inertia::render('Servicios');
})->name('servicios');

Route::get('/portafolio', function () {
    return Inertia::render('Portafolio', [
        'projects' => \App\Models\Project::with(['images', 'technologies'])
            ->where('is_active', true)
            ->latest('created_at')
            ->get(),
    ]);
})->name('portafolio');

Route::get('/contacto', function () {
    return Inertia::render('Contacto');
})->name('contacto');

Route::get('/about', function () {
    $testimonials = \App\Models\Testimonial::active()->limit(8)->get();
    $activeTechnologies = \App\Models\Technology::where('is_active', true)
        ->orderBy('category')
        ->get();
    return Inertia::render('About', [
        'testimonials' => $testimonials,
        'technologies' => $activeTechnologies,
    ]);
})->name('about');

// Blog public routes
Route::get('/blog', function () {
    $posts = \App\Models\Post::published()->latest()->paginate(9);
    return Inertia::render('Blog/Index', [
        'posts' => $posts,
    ]);
})->name('blog');

Route::get('/blog/{post}', [PostController::class, 'publicShow'])->name('blog.show');

Route::post('/contacto', [ContactMessageController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contacto.store');

Route::get('/dashboard', function () {
    $activeProjects = \App\Models\Project::where('is_active', true)->count();
    $totalTechnologies = \App\Models\Technology::where('is_active', true)->count();
    $pendingMessages = \App\Models\ContactMessage::where('is_read', false)->count();
    $totalProjects = \App\Models\Project::count();
    $recentTechnologies = \App\Models\Technology::where('is_active', true)
        ->orderBy('category')
        ->limit(8)
        ->pluck('name')
        ->toArray();

    return Inertia::render('Dashboard', [
        'stats' => [
            'active_projects' => $activeProjects,
            'total_technologies' => $totalTechnologies,
            'pending_messages' => $pendingMessages,
            'total_projects' => $totalProjects,
        ],
        'recentTechnologies' => $recentTechnologies,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Technologies CRUD
    Route::resource('dashboard/technologies', TechnologyController::class)->names('technologies')->except(['create', 'edit', 'show']);

    // Projects CRUD
    Route::resource('dashboard/projects', ProjectController::class)->names('projects');

    // Messages management
    Route::get('/dashboard/messages', [ContactMessageController::class, 'index'])->name('messages.index');
    Route::get('/dashboard/messages/{message}', [ContactMessageController::class, 'show'])->name('messages.show');
    Route::patch('/dashboard/messages/{message}/read', [ContactMessageController::class, 'markAsRead'])->name('messages.markAsRead');
    Route::patch('/dashboard/messages/{message}/unread', [ContactMessageController::class, 'markAsUnread'])->name('messages.markAsUnread');
    Route::delete('/dashboard/messages/{message}', [ContactMessageController::class, 'destroy'])->name('messages.destroy');
    Route::post('/dashboard/messages/bulk-delete', [ContactMessageController::class, 'destroyMultiple'])->name('messages.bulkDelete');

    // Posts CRUD
    Route::resource('dashboard/posts', PostController::class)->names('posts')->except(['create', 'edit', 'show']);

    // Testimonials CRUD
    Route::resource('dashboard/testimonials', TestimonialController::class)->names('testimonials')->except(['create', 'edit', 'show']);

    // Analytics
    Route::get('/dashboard/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // Dashboard search
    Route::get('/dashboard/search', [SearchController::class, 'dashboardSearch'])->name('dashboard.search');

    // Image reorder API
    Route::put('/dashboard/projects/{project}/images/reorder', function (\App\Models\Project $project, \Illuminate\Http\Request $request) {
        $request->validate([
            'order' => 'required|array',
            'order.*' => 'integer|exists:project_images,id',
        ]);

        foreach ($request->order as $index => $imageId) {
            $project->images()->where('id', $imageId)->update(['order_index' => $index]);
        }

        return response()->json(['message' => 'Images reordered successfully.']);
    })->name('projects.images.reorder');
});

require __DIR__.'/auth.php';
