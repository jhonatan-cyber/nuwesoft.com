<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SubscriberController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $existing = Subscriber::where('email', $validated['email'])->first();

        if ($existing) {
            if (!$existing->is_active) {
                $existing->resubscribe();
                return back()->with('success', 'You have been resubscribed to our newsletter!');
            }
            return back()->with('info', 'You are already subscribed to our newsletter.');
        }

        Subscriber::create([
            'email' => $validated['email'],
        ]);

        return back()->with('success', 'Thanks for subscribing! You\'ll receive our latest posts.');
    }

    public function unsubscribe(string $token)
    {
        $subscriber = Subscriber::where('token', $token)->firstOrFail();
        $subscriber->unsubscribe();

        return Inertia::render('Unsubscribe', [
            'email' => $subscriber->email,
        ]);
    }

    public function unsubscribeConfirm(Request $request, string $token)
    {
        $subscriber = Subscriber::where('token', $token)->firstOrFail();
        $subscriber->unsubscribe();

        return redirect()->route('blog')->with('success', 'You have been unsubscribed from our newsletter.');
    }

    // Dashboard methods
    public function index()
    {
        $subscribers = Subscriber::latest()->paginate(20);

        return Inertia::render('Dashboard/Subscribers/Index', [
            'subscribers' => $subscribers,
        ]);
    }

    public function destroy(Subscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('success', 'Subscriber deleted.');
    }

    public function toggle(Subscriber $subscriber)
    {
        if ($subscriber->is_active) {
            $subscriber->unsubscribe();
        } else {
            $subscriber->resubscribe();
        }

        return back()->with('success', 'Subscriber status updated.');
    }
}
