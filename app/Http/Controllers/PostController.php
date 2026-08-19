<?php

namespace App\Http\Controllers;

use App\Jobs\BulkNotifySubscribers;
use App\Models\Post;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 12);
        $query = Post::query();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if ($request->has('category')) {
            $query->where('category', $request->input('category'));
        }

        $posts = $query->latest()->paginate($perPage)->withQueryString();

        return Inertia::render('Dashboard/Posts/Index', [
            'posts' => $posts,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'category' => 'required|string|max:255',
            'cover_image' => 'nullable|image|mimes:jpeg,png,gif,webp|max:5120',
            'is_published' => 'sometimes|boolean',
            'is_featured' => 'sometimes|boolean',
            'publish_at' => 'nullable|date|after_or_equal:now',
        ]);

        $validated['slug'] = Str::slug($validated['title']);
        $validated['is_published'] = $validated['is_published'] ?? false;
        $validated['is_featured'] = $validated['is_featured'] ?? false;

        // If publish_at is set, mark as published but not yet live
        if (!empty($validated['publish_at'])) {
            $validated['is_published'] = true;
        }

        if ($request->hasFile('cover_image')) {
            $result = $this->uploadToCloudinary($request->file('cover_image'), 'blog/covers');
            $validated['cover_image'] = $result['url'] ?? null;
        } else {
            $validated['cover_image'] = null;
        }

        $post = Post::create($validated);

        // Only notify immediately if published now (not scheduled for future)
        if ($post->is_published && !$post->publish_at) {
            $this->notifySubscribers($post);
        }

        return redirect()->back()->with('success', 'Post created successfully.');
    }

    public function show(Post $post)
    {
        if (!$post->is_published && auth()->guest()) {
            abort(404);
        }

        $post->incrementViews();

        return Inertia::render('Blog/Show', [
            'post' => $post,
        ]);
    }

    public function edit(Post $post)
    {
        return Inertia::render('Dashboard/Posts/Form', [
            'post' => $post,
        ]);
    }

    public function update(Request $request, Post $post)
    {
        $wasPublished = $post->is_published;

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'category' => 'required|string|max:255',
            'cover_image' => 'nullable|image|mimes:jpeg,png,gif,webp|max:5120',
            'is_published' => 'sometimes|boolean',
            'is_featured' => 'sometimes|boolean',
            'publish_at' => 'nullable|date|after_or_equal:now',
        ]);

        if (isset($validated['title']) && $validated['title'] !== $post->title) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        // Handle publish_at logic
        if (!empty($validated['publish_at'])) {
            $validated['is_published'] = true;
        }

        // If publish_at cleared and was scheduled, keep published
        if (empty($validated['publish_at']) && isset($validated['publish_at'])) {
            $validated['publish_at'] = null;
        }

        if ($request->hasFile('cover_image')) {
            if ($post->cover_image && str_contains($post->cover_image, 'cloudinary')) {
                try {
                    $publicId = $this->extractPublicId($post->cover_image);
                    $this->deleteFromCloudinary($publicId);
                } catch (\Exception $e) {
                    Log::error('Failed to delete old cover image', ['error' => $e->getMessage()]);
                }
            }

            $result = $this->uploadToCloudinary($request->file('cover_image'), 'blog/covers');
            $validated['cover_image'] = $result['url'] ?? null;
        }

        $post->update($validated);

        // Notify only when transitioning from draft/unpublished to live (not scheduled)
        if (!$wasPublished && $post->is_published && !$post->publish_at) {
            $this->notifySubscribers($post);
        }

        return redirect()->route('posts.index')->with('success', 'Post updated successfully.');
    }

    public function destroy(Post $post)
    {
        if ($post->cover_image && str_contains($post->cover_image, 'cloudinary')) {
            try {
                $publicId = $this->extractPublicId($post->cover_image);
                $this->deleteFromCloudinary($publicId);
            } catch (\Exception $e) {
                Log::error('Failed to delete cover image', ['error' => $e->getMessage()]);
            }
        }

        $post->delete();

        return redirect()->route('posts.index')->with('success', 'Post deleted successfully.');
    }

    public function publicIndex()
    {
        return Post::published()
            ->latest()
            ->limit(12)
            ->get();
    }

    public function publicShow(Post $post)
    {
        if (!$post->is_published) {
            abort(404);
        }

        $post->incrementViews();

        return Inertia::render('Blog/Show', [
            'post' => $post,
        ]);
    }

    private function notifySubscribers(Post $post): void
    {
        $subscriberCount = Subscriber::active()->count();

        if ($subscriberCount === 0) {
            Log::info('No active subscribers to notify', ['post' => $post->title]);
            return;
        }

        // Dispatch a single job that handles all subscribers asynchronously
        BulkNotifySubscribers::dispatch($post);

        Log::info('Bulk newsletter job dispatched', [
            'post' => $post->title,
            'subscriber_count' => $subscriberCount,
        ]);
    }

    private function uploadToCloudinary($file, string $folder): ?array
    {
        try {
            $cloudinary = app(\App\Services\CloudinaryService::class);
            return $cloudinary->upload($file, $folder);
        } catch (\Exception $e) {
            Log::error('Cloudinary upload failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function deleteFromCloudinary(string $publicId): void
    {
        $cloudinary = app(\App\Services\CloudinaryService::class);
        $cloudinary->delete($publicId);
    }

    private function extractPublicId(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $path = ltrim($path, '/');
        $path = preg_replace('#^v\d+/#', '', $path);
        $path = preg_replace('#\.[^.]+$#', '', $path);

        return $path;
    }
}
