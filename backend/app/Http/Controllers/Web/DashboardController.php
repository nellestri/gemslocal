<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\EventBooking;
use App\Models\Product;
use App\Models\Message;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Order statistics
        $totalOrders = Order::where('user_id', $user->id)->count();
        $pendingOrders = Order::where('user_id', $user->id)
            ->where('status', Order::STATUS_PENDING)
            ->count();
        $completedOrders = Order::where('user_id', $user->id)
            ->where('status', Order::STATUS_DELIVERED)
            ->count();

        // Recent orders
        $recentOrders = Order::with(['vendor', 'orderItems'])
            ->where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        // Event bookings
        $eventBookings = EventBooking::with('event')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        // Wishlist count
        $wishlistCount = $user->wishlists()->count();

        // Unread messages count
        $unreadMessages = Message::where('receiver_id', $user->id)
            ->where('is_read', false)
            ->count();

        // Recommended products (based on user's order history)
        $recommendedProducts = Product::with(['user', 'vendor'])
            ->where('status', Product::STATUS_APPROVED)
            ->where('is_featured', true)
            ->latest()
            ->limit(6)
            ->get();

        return view('web.dashboard', compact(
            'totalOrders',
            'pendingOrders',
            'completedOrders',
            'recentOrders',
            'eventBookings',
            'wishlistCount',
            'unreadMessages',
            'recommendedProducts'
        ));
    }
}
