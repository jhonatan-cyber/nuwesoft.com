<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactMessageController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->query('filter', 'all');

        $query = ContactMessage::query()->latest();

        if ($filter === 'unread') {
            $query->unread();
        } elseif ($filter === 'read') {
            $query->whereNotNull('read_at');
        }

        $messages = $query->paginate(15)->withQueryString();

        return Inertia::render('Dashboard/ContactMessages/Index', [
            'messages' => $messages,
            'filter' => $filter,
            'stats' => [
                'total' => ContactMessage::count(),
                'unread' => ContactMessage::unread()->count(),
                'read' => ContactMessage::whereNotNull('read_at')->count(),
            ],
        ]);
    }

    public function markRead(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->markAsRead();

        return back();
    }

    public function markUnread(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->markAsUnread();

        return back();
    }

    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->delete();

        return back();
    }
}
