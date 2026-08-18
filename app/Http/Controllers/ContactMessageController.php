<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Mail\ContactMessageReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class ContactMessageController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $message = ContactMessage::create($validated);

        // Send email notification to admin
        try {
            $adminEmail = config('mail.from.address', 'admin@nuwesoft.com');
            Mail::to($adminEmail)->send(new ContactMessageReceived($message));
        } catch (\Exception $e) {
            \Log::error('Failed to send contact message email: ' . $e->getMessage());
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Message sent successfully.'], 201)
            : back()->with('success', 'Message sent successfully.');
    }

    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $query = ContactMessage::query();

        if ($request->has('filter')) {
            $filter = $request->input('filter');
            if ($filter === 'unread') {
                $query->where('is_read', false);
            } elseif ($filter === 'read') {
                $query->where('is_read', true);
            }
        }

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $messages = $query->latest()->paginate($perPage)->withQueryString();

        return Inertia::render('Dashboard/Messages/Index', [
            'messages' => $messages,
        ]);
    }

    public function show(ContactMessage $message)
    {
        $message->update(['is_read' => true]);

        return Inertia::render('Dashboard/Messages/Show', [
            'message' => $message,
        ]);
    }

    public function markAsRead(ContactMessage $message)
    {
        $message->update(['is_read' => true]);

        return back()->with('success', 'Message marked as read.');
    }

    public function markAsUnread(ContactMessage $message)
    {
        $message->update(['is_read' => false]);

        return back()->with('success', 'Message marked as unread.');
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return redirect()->route('messages.index')->with('success', 'Message deleted successfully.');
    }

    public function destroyMultiple(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:contact_messages,id',
        ]);

        ContactMessage::whereIn('id', $request->ids)->delete();

        return back()->with('success', 'Selected messages deleted successfully.');
    }
}
