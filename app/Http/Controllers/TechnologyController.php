<?php

namespace App\Http\Controllers;

use App\Models\Technology;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use App\Services\CloudinaryService;

class TechnologyController extends Controller
{
    protected $cloudinary;

    public function __construct(CloudinaryService $cloudinary)
    {
        $this->cloudinary = $cloudinary;
    }

    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 24);
        return Inertia::render('Dashboard/Technologies/Index', [
            'technologies' => Technology::latest()->paginate($perPage)->withQueryString()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'is_active' => 'required|boolean',
            'logo' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            $result = $this->cloudinary->upload($request->file('logo'), 'technologies');
            $validated['logo_url'] = $result['secure_url'];
            $validated['public_id'] = $result['public_id'];
        }

        Technology::create($validated);

        return redirect()->back();
    }

    public function update(Request $request, Technology $technology)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'is_active' => 'required|boolean',
            'logo' => 'nullable|image|max:2048',
        ]);

        $oldPublicId = $technology->public_id;

        if ($request->hasFile('logo')) {
            $result = $this->cloudinary->upload($request->file('logo'), 'technologies');
            $validated['logo_url'] = $result['secure_url'];
            $validated['public_id'] = $result['public_id'];
        }

        $technology->update($validated);

        // El logo antiguo quedaría huérfano en el CDN si no se borra tras
        // reemplazarlo; un fallo del CDN no debe romper la actualización.
        if (filled($oldPublicId) && $oldPublicId !== $technology->public_id) {
            try {
                $this->cloudinary->delete($oldPublicId);
            } catch (\Throwable $e) {
                Log::warning('No se pudo borrar el logo antiguo de la tecnología '.$technology->id.': '.$e->getMessage());
            }
        }

        return redirect()->back();
    }

    public function destroy(Technology $technology)
    {
        // Borrar el logo del CDN si es un asset de Cloudinary (public_id). Los
        // logos externos (seeder) o tecnologías sin logo se saltan la llamada.
        // Un fallo del CDN no debe impedir eliminar el registro.
        if ($technology->public_id) {
            try {
                $this->cloudinary->delete($technology->public_id);
            } catch (\Throwable $e) {
                Log::warning('No se pudo borrar el logo de la tecnología '.$technology->id.': '.$e->getMessage());
            }
        }

        $technology->delete();

        return redirect()->back();
    }
}
