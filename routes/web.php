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
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\RssFeedController;
use App\Http\Controllers\ImageUploadController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Sitemap & RSS
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/feed.xml', RssFeedController::class)->name('rss');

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

Route::get('/blog/{post:slug}', [PostController::class, 'publicShow'])->name('blog.show');

Route::post('/contacto', [ContactMessageController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contacto.store');

Route::post('/subscribe', [SubscriberController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('subscriber.store');
Route::get('/unsubscribe/{token}', [SubscriberController::class, 'unsubscribe'])->name('subscriber.unsubscribe');
Route::post('/unsubscribe/{token}', [SubscriberController::class, 'unsubscribeConfirm'])->name('subscriber.unsubscribe.confirm');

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
        'pendingMessages' => $pendingMessages,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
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

    // Image upload for TipTap editor
    Route::post('/dashboard/upload-image', [ImageUploadController::class, 'store'])->name('dashboard.uploadImage');

    // Subscribers management
    Route::get('/dashboard/subscribers', [SubscriberController::class, 'index'])->name('subscribers.index');
    Route::delete('/dashboard/subscribers/{subscriber}', [SubscriberController::class, 'destroy'])->name('subscribers.destroy');
    Route::patch('/dashboard/subscribers/{subscriber}/toggle', [SubscriberController::class, 'toggle'])->name('subscribers.toggle');

    // Testimonials CRUD
    Route::resource('dashboard/testimonials', TestimonialController::class)->names('testimonials')->except(['create', 'edit', 'show']);

    // Analytics
    Route::get('/dashboard/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // Dashboard search
    Route::get('/dashboard/search', [SearchController::class, 'dashboardSearch'])->name('dashboard.search');

    // Email notifications tracking
    Route::get('/dashboard/emails', [\App\Http\Controllers\EmailNotificationController::class, 'index'])->name('email-notifications.index');
    Route::post('/dashboard/emails/{notification}/retry', [\App\Http\Controllers\EmailNotificationController::class, 'retry'])->name('email-notifications.retry');
    Route::post('/dashboard/emails/retry-all', [\App\Http\Controllers\EmailNotificationController::class, 'retryAll'])->name('email-notifications.retry-all');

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

    // Trash
    Route::get('/dashboard/trash', [\App\Http\Controllers\TrashController::class, 'index'])->name('trash.index');
    Route::post('/dashboard/trash/{type}/{id}/restore', [\App\Http\Controllers\TrashController::class, 'restore'])->name('trash.restore');
    Route::delete('/dashboard/trash/{type}/{id}/force-delete', [\App\Http\Controllers\TrashController::class, 'forceDelete'])->name('trash.forceDelete');
    Route::post('/dashboard/trash/force-delete-multiple', [\App\Http\Controllers\TrashController::class, 'forceDeleteMultiple'])->name('trash.forceDeleteMultiple');
    Route::post('/dashboard/trash/empty-all', [\App\Http\Controllers\TrashController::class, 'emptyAll'])->name('trash.emptyAll');
});

require __DIR__.'/auth.php';

// Two-Factor Authentication
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'show'])->name('two-factor.settings');
    Route::post('/profile/2fa/generate', [\App\Http\Controllers\TwoFactorController::class, 'generate'])->name('two-factor.generate');
    Route::post('/profile/2fa/confirm', [\App\Http\Controllers\TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('/profile/2fa', [\App\Http\Controllers\TwoFactorController::class, 'destroy'])->name('two-factor.destroy');
    Route::post('/profile/2fa/recovery-codes', [\App\Http\Controllers\TwoFactorController::class, 'regenerateRecoveryCodes'])->name('two-factor.recovery-codes');
});

// 2FA Challenge (during login, user has partial auth)
Route::middleware(['web', 'guest'])->group(function () {
    Route::get('/two-factor-challenge', [\App\Http\Controllers\TwoFactorChallengeController::class, 'show'])->name('two-factor.show');
    Route::post('/two-factor-challenge', [\App\Http\Controllers\TwoFactorChallengeController::class, 'store'])->name('two-factor.verify');
});
