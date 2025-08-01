<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Product;
use App\Models\Order;
use App\Models\Event;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'total_vendors' => Vendor::where('status', Vendor::STATUS_APPROVED)->count(),
            'pending_vendors' => Vendor::where('status', Vendor::STATUS_PENDING)->count(),
            'total_products' => Product::where('status', Product::STATUS_APPROVED)->count(),
            'pending_products' => Product::where('status', Product::STATUS_PENDING)->count(),
            'total_orders' => Order::count(),
            'pending_orders' => Order::where('status', Order::STATUS_PENDING)->count(),
            'total_events' => Event::count(),
            'total_revenue' => Order::where('status', '!=', Order::STATUS_CANCELLED)->sum('total_amount'),
        ];

        $recentOrders = Order::with(['user', 'vendor'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $topVendors = Vendor::withCount('orders')
            ->orderBy('orders_count', 'desc')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'recent_orders' => $recentOrders,
                'top_vendors' => $topVendors,
            ],
        ]);
    }
}
