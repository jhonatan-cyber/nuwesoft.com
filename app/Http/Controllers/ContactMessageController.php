<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Http\Requests\ContactMessageRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContactMessageController extends Controller
{
    public function index(): Response
    {
        $messages = ContactMessage::latest()->paginate(15)->withQueryString();

        return Inertia::render('Dashboard/Messages/Index', [
            'messages' => $messages,
        ]);
    }

    public function store(ContactMessageRequest $request): RedirectResponse
    {
        ContactMessage::create($request->validated());

        return redirect()->back()->with('success', 'Mensaje enviado correctamente.');
    }

    public function markAsRead(ContactMessage $message): RedirectResponse
    {
        $message->update(['is_read' => true]);

        return redirect()->back()->with('success', 'Mensaje marcado como leído.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return redirect()->route('messages.index')->with('success', 'Mensaje eliminado correctamente.');
    }

    public function exportCsv()
    {
        $messages = ContactMessage::latest()->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="mensajes-contacto-' . now()->format('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($messages) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Nombre', 'Email', 'Mensaje', 'Leído', 'Fecha']);

            foreach ($messages as $message) {
                fputcsv($file, [
                    $message->id,
                    $message->name,
                    $message->email,
                    $message->message,
                    $message->is_read ? 'Sí' : 'No',
                    $message->created_at->format('Y-m-d H:i'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
