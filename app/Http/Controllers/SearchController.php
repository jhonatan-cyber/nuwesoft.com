<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Technology;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->input('q', '');

        if (strlen($query) < 2) {
            return response()->json(['projects' => [], 'technologies' => [], 'posts' => []]);
        }

        $projects = Project::where('is_active', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('desc', 'like', "%{$query}%")
                  ->orWhere('category', 'like', "%{$query}%");
            })
            ->with('images')
            ->limit(10)
            ->get();

        $technologies = Technology::where('is_active', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('category', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get();

        $posts = \App\Models\Post::published()
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('content', 'like', "%{$query}%");
            })
            ->limit(5)
            ->get();

        return response()->json([
            'projects' => $projects,
            'technologies' => $technologies,
            'posts' => $posts,
        ]);
    }

    public function dashboardSearch(Request $request)
    {
        $query = $request->input('q', '');

        if (strlen($query) < 2) {
            return response()->json(['projects' => [], 'technologies' => [], 'messages' => []]);
        }

        $projects = Project::where(function ($q) use ($query) {
            $q->where('name', 'like', "%{$query}%")
              ->orWhere('desc', 'like', "%{$query}%");
        })->limit(5)->get(['id', 'name', 'category', 'is_active']);

        $technologies = Technology::where(function ($q) use ($query) {
            $q->where('name', 'like', "%{$query}%")
              ->orWhere('category', 'like', "%{$query}%");
        })->limit(5)->get(['id', 'name', 'category', 'is_active']);

        $messages = \App\Models\ContactMessage::where(function ($q) use ($query) {
            $q->where('name', 'like', "%{$query}%")
              ->orWhere('email', 'like', "%{$query}%")
              ->orWhere('message', 'like', "%{$query}%");
        })->limit(5)->get(['id', 'name', 'email', 'is_read']);

        return response()->json([
            'projects' => $projects,
            'technologies' => $technologies,
            'messages' => $messages,
        ]);
    }
}
