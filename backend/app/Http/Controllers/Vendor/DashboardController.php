<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\VendorNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'vendor']);
    }

    public function index()
    {
        $vendor = auth()->user()->vendor;
        
        // Basic Statistics
        $stats = [
            'total_products' => $vendor->products()->count(),
            'active_products' => $vendor->products()->where('status', Product::STATUS_APPROVED)->count(),
            'pending_products' => $vendor->products()->where('status', Product::STATUS_PENDING)->count(),
            'total_orders' => $vendor->orders()->count(),
            'pending_orders' => $vendor->orders()->where('status', Order::STATUS_PENDING)->count(),
            'completed_orders' => $vendor->orders()->where('status', Order::STATUS_DELIVERED)->count(),
            'total_revenue' => $vendor->orders()->where('status', '!=', Order::STATUS_CANCELLED)->sum('total_amount'),
            'monthly_revenue' => $vendor->orders()
                ->where('status', '!=', Order::STATUS_CANCELLED)
                ->whereMonth('created_at', now()->month)
                ->sum('total_amount'),
        ];

        // Recent Orders
        $recentOrders = $vendor->orders()
            ->with(['user', 'orderItems.product'])
            ->latest()
            ->limit(10)
            ->get();

        // Low Stock Products
        $lowStockProducts = $vendor->products()
            ->where('track_inventory', true)
            ->where('stock_quantity', '<=', DB::raw('low_stock_threshold'))
            ->where('stock_quantity', '>', 0)
            ->limit(10)
            ->get();

        // Out of Stock Products
        $outOfStockProducts = $vendor->products()
            ->where('track_inventory', true)
            ->where('stock_quantity', 0)
            ->limit(10)
            ->get();

        // Revenue Chart Data (Last 30 days)
        $revenueData = $vendor->orders()
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_amount) as revenue'),
                DB::raw('COUNT(*) as orders')
            )
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Top Selling Products
        $topProducts = $vendor->products()
            ->withCount(['orderItems as total_sold' => function ($query) {
                $query->select(DB::raw('SUM(quantity)'));
            }])
            ->orderBy('total_sold', 'desc')
            ->limit(5)
            ->get();

        // Recent Notifications
        $notifications = $vendor->notifications()
            ->latest()
            ->limit(5)
            ->get();

        // Unread Notifications Count
        $unreadNotifications = $vendor->notifications()
            ->where('is_read', false)
            ->count();

        return view('vendor.dashboard', compact(
            'vendor',
            'stats',
            'recentOrders',
            'lowStockProducts',
            'outOfStockProducts',
            'revenueData',
            'topProducts',
            'notifications',
            'unreadNotifications'
        ));
    }

    public function notifications()
    {
        $vendor = auth()->user()->vendor;
        
        $notifications = $vendor->notifications()
            ->latest()
            ->paginate(20);

        return view('vendor.notifications.index', compact('notifications'));
    }

    public function markNotificationAsRead(VendorNotification $notification)
    {
        $this->authorize('update', $notification);
        
        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }
}
