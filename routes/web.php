<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TechnologyController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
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
Route::get('/api/portafolio', [ProjectController::class, 'publicIndex'])->name('portafolio.data');

Route::get('/contacto', function () {
    return Inertia::render('Contacto');
})->name('contacto');

// Páginas legales (comparten el componente Legal, prop `doc`)
Route::get('/privacidad', fn () => Inertia::render('Legal', ['doc' => 'privacy']))->name('privacidad');
Route::get('/terminos', fn () => Inertia::render('Legal', ['doc' => 'terms']))->name('terminos');

// SEO server-side
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::post('/contacto', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contacto.store');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Contact messages inbox
    Route::get('dashboard/contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
    Route::patch('dashboard/contact-messages/{contactMessage}/read', [ContactMessageController::class, 'markRead'])->name('contact-messages.mark-read');
    Route::patch('dashboard/contact-messages/{contactMessage}/unread', [ContactMessageController::class, 'markUnread'])->name('contact-messages.mark-unread');
    Route::delete('dashboard/contact-messages/{contactMessage}', [ContactMessageController::class, 'destroy'])->name('contact-messages.destroy');

    // Technologies CRUD
    Route::resource('dashboard/technologies', TechnologyController::class)->names('technologies')->except(['create', 'edit', 'show']);

    // Projects CRUD
    Route::resource('dashboard/projects', ProjectController::class)->names('projects');
});

require __DIR__.'/auth.php';
