<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Post;
use App\Models\Testimonial;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TrashController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'all');

        $counts = [
            'projects' => Project::onlyTrashed()->count(),
            'posts' => Post::onlyTrashed()->count(),
            'testimonials' => Testimonial::onlyTrashed()->count(),
            'messages' => ContactMessage::onlyTrashed()->count(),
        ];

        $counts['all'] = array_sum($counts);

        $query = match ($tab) {
            'projects' => Project::onlyTrashed()->with('images'),
            'posts' => Post::onlyTrashed(),
            'testimonials' => Testimonial::onlyTrashed(),
            'messages' => ContactMessage::onlyTrashed(),
            default => null,
        };

        $items = null;
        if ($query) {
            $items = $query->latest('deleted_at')->paginate(15)->withQueryString();
        }

        return Inertia::render('Dashboard/Trash/Index', [
            'items' => $items,
            'tab' => $tab,
            'counts' => $counts,
        ]);
    }

    public function restore(string $type, int $id)
    {
        $model = $this->getModelClass($type);

        if (!$model) {
            return back()->withErrors(['error' => 'Invalid trash type.']);
        }

        $item = $model::onlyTrashed()->findOrFail($id);
        $item->restore();

        return back()->with('success', ucfirst($type) . ' restored successfully.');
    }

    public function forceDelete(string $type, int $id)
    {
        $model = $this->getModelClass($type);

        if (!$model) {
            return back()->withErrors(['error' => 'Invalid trash type.']);
        }

        $item = $model::onlyTrashed()->findOrFail($id);

        // For projects, also delete images from Cloudinary
        if ($model === Project::class && method_exists($item, 'deleteAllImages')) {
            $item->deleteAllImages();
        }

        $item->forceDelete();

        return back()->with('success', ucfirst($type) . ' permanently deleted.');
    }

    public function forceDeleteMultiple(Request $request)
    {
        $request->validate([
            'type' => 'required|string|in:projects,posts,testimonials,messages',
            'ids' => 'required|array',
            'ids.*' => 'integer',
        ]);

        $model = $this->getModelClass($request->type);

        if (!$model) {
            return back()->withErrors(['error' => 'Invalid trash type.']);
        }

        $items = $model::onlyTrashed()->whereIn('id', $request->ids)->get();

        foreach ($items as $item) {
            if ($model === Project::class && method_exists($item, 'deleteAllImages')) {
                $item->deleteAllImages();
            }
            $item->forceDelete();
        }

        return back()->with('success', count($items) . ' item(s) permanently deleted.');
    }

    public function emptyAll()
    {
        $models = [Project::class, Post::class, Testimonial::class, ContactMessage::class];

        foreach ($models as $model) {
            $items = $model::onlyTrashed()->get();
            foreach ($items as $item) {
                if (method_exists($item, 'deleteAllImages')) {
                    $item->deleteAllImages();
                }
                $item->forceDelete();
            }
        }

        return back()->with('success', 'Trash emptied successfully.');
    }

    private function getModelClass(string $type): ?string
    {
        return match ($type) {
            'projects' => Project::class,
            'posts' => Post::class,
            'testimonials' => Testimonial::class,
            'messages' => ContactMessage::class,
            default => null,
        };
    }
}
