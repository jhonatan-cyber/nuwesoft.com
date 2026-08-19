<?php

namespace App\Http\Controllers;

use App\Services\CloudinaryService;
use Illuminate\Http\Request;

class ImageUploadController extends Controller
{
    public function store(Request $request, CloudinaryService $cloudinary)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,gif,webp|max:5120',
        ]);

        try {
            $result = $cloudinary->upload($request->file('image'), 'blog/content');

            return response()->json([
                'url' => $result['url'],
                'alt' => $request->input('alt', ''),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to upload image. Please try again.',
            ], 500);
        }
    }
}
