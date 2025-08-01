<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventBooking;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::where('is_active', true);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        // Filter by upcoming/past
        if ($request->filled('filter')) {
            if ($request->filter === 'upcoming') {
                $query->where('start_date', '>', now());
            } elseif ($request->filter === 'past') {
                $query->where('end_date', '<', now());
            }
        } else {
            // Default to upcoming events
            $query->where('start_date', '>', now());
        }

        $events = $query->orderBy('start_date')->paginate(12);

        return view('web.events.index', compact('events'));
    }

    public function show(Event $event)
    {
        $event->load('bookings.user');

        // Check if user has booked this event
        $userBooking = null;
        if (auth()->check()) {
            $userBooking = EventBooking::where('user_id', auth()->id())
                ->where('event_id', $event->id)
                ->first();
        }

        // Check if user has this in wishlist
        $inWishlist = false;
        if (auth()->check()) {
            $inWishlist = auth()->user()->wishlists()
                ->where('wishlistable_type', Event::class)
                ->where('wishlistable_id', $event->id)
                ->exists();
        }

        return view('web.events.show', compact('event', 'userBooking', 'inWishlist'));
    }

    public function book(Request $request, Event $event)
    {
        $request->validate([
            'participants' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        // Check if event is still active and upcoming
        if (!$event->is_active || $event->start_date <= now()) {
            return back()->with('error', 'This event is no longer available for booking.');
        }

        // Check if user already booked this event
        $existingBooking = EventBooking::where('user_id', auth()->id())
            ->where('event_id', $event->id)
            ->first();

        if ($existingBooking) {
            return back()->with('error', 'You have already booked this event.');
        }

        // Check if there are enough slots
        $currentBookings = $event->bookings()->sum('participants');
        if ($event->max_participants && ($currentBookings + $request->participants) > $event->max_participants) {
            return back()->with('error', 'Not enough slots available for this event.');
        }

        $totalAmount = $event->price * $request->participants;

        EventBooking::create([
            'event_id' => $event->id,
            'user_id' => auth()->id(),
            'participants' => $request->participants,
            'total_amount' => $totalAmount,
            'status' => 'pending',
            'notes' => $request->notes,
        ]);

        return back()->with('success', 'Event booked successfully! You will receive a confirmation soon.');
    }
}
