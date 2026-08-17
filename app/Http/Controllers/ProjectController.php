<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Technology;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $projects = Project::with(['images', 'technologies'])->latest()->paginate($perPage)->withQueryString();
        $technologies = \App\Models\Technology::where('is_active', true)->get();

        return Inertia::render('Dashboard/Projects/Index', [
            'projects' => $projects,
            'technologies' => $technologies,
        ]);
    }

    public function create()
    {
        return Inertia::render('Dashboard/Projects/ProjectForm', [
            'technologies' => Technology::where('is_active', true)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'stack' => 'nullable',
            'technologies' => 'nullable|array',
            'desc' => 'nullable|string',
            'icon' => 'nullable|string',
            'images.*' => 'nullable|image|mimes:jpeg,png,gif,webp|max:5120',
            'project_url' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $project = Project::create([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'stack' => $this->normalizeStack($validated['stack'] ?? []),
            'desc' => $validated['desc'] ?? '',
            'icon' => $validated['icon'] ?? 'Briefcase',
            'project_url' => $validated['project_url'] ?? '',
            'is_active' => $validated['is_active'] ?? true,
        ]);

        if ($request->has('technologies')) {
            $project->technologies()->sync($validated['technologies']);
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $project->uploadImage($image);
            }
        }

        return Redirect::route('projects.index')->with('success', 'Project created successfully.');
    }

    public function edit(Project $project)
    {
        $project->load('images');

        return Inertia::render('Dashboard/Projects/ProjectForm', [
            'project' => $project,
            'technologies' => Technology::where('is_active', true)->get(),
        ]);
    }

    public function update(Request $request, Project $project)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'stack' => 'nullable',
            'technologies' => 'nullable|array',
            'desc' => 'nullable|string',
            'icon' => 'nullable|string',
            'images.*' => 'nullable|image|mimes:jpeg,png,gif,webp|max:5120',
            'remove_images' => 'nullable|array',
            'project_url' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $project->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'stack' => $this->normalizeStack($validated['stack'] ?? []),
            'desc' => $validated['desc'] ?? '',
            'icon' => $validated['icon'] ?? 'Briefcase',
            'project_url' => $validated['project_url'] ?? '',
            'is_active' => $validated['is_active'] ?? $project->is_active,
        ]);

        if ($request->has('technologies')) {
            $project->technologies()->sync($validated['technologies']);
        }

        if ($request->has('remove_images') && is_array($request->remove_images)) {
            foreach ($request->remove_images as $imageId) {
                $project->deleteImage($imageId);
            }
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $project->uploadImage($image);
            }
        }

        return Redirect::route('projects.index')->with('success', 'Project updated successfully.');
    }

    /**
     * The dashboard form sends the stack as a JSON string (FormData cannot
     * carry nested arrays without appending per item), so decode it here.
     */
    private function normalizeStack(mixed $stack): array
    {
        if (is_string($stack)) {
            $decoded = json_decode($stack, true);

            return is_array($decoded) ? $decoded : [];
        }

        return is_array($stack) ? $stack : [];
    }

    public function destroy(Project $project)
    {
        $project->deleteAllImages();
        $project->delete();

        return Redirect::route('projects.index')->with('success', 'Project deleted successfully.');
    }

    public function publicIndex()
    {
        return Project::with(['images', 'technologies'])
            ->where('is_active', true)
            ->latest('created_at')
            ->get();
    }
}
