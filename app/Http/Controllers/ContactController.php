<?php

namespace App\Http\Controllers;

use App\Jobs\SendContactNotification;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ContactController extends Controller
{
    /**
     * Store a new contact message and notify the team.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'mensaje' => ['required', 'string', 'max:5000'],
        ]);

        $contactMessage = ContactMessage::create([
            'name' => $validated['nombre'],
            'email' => $validated['email'],
            'message' => $validated['mensaje'],
        ]);

        try {
            // Envío asíncrono con reintentos (3 intentos, backoff 10s/30s): el job
            // SendContactNotification captura el locale del request.
            SendContactNotification::dispatch($contactMessage);
        } catch (\Throwable $e) {
            // The message is already stored; a failed notification should not lose it.
            Log::error('No se pudo encolar la notificación de contacto: '.$e->getMessage());
        }

        return back()->with('success', __('contacto.flash_success'));
    }
}
