<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\VendorAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'vendor']);
    }

    public function index(Request $request)
    {
        $vendor = auth()->user()->vendor;
        $period = $request->get('period', '30'); // days
        $startDate = now()->subDays($period);

        // Revenue Analytics
        $revenueData = $this->getRevenueAnalytics($vendor, $startDate);
        
        // Product Analytics
        $productAnalytics = $this->getProductAnalytics($vendor, $startDate);
        
        // Customer Analytics
        $customerAnalytics = $this->getCustomerAnalytics($vendor, $startDate);
        
        // Order Analytics
        $orderAnalytics = $this->getOrderAnalytics($vendor, $startDate);

        // Top performing products
        $topProducts = $vendor->products()
            ->withCount(['orderItems as total_sold' => function ($query) use ($startDate) {
                $query->select(DB::raw('SUM(quantity)'))
                      ->whereHas('order', function ($orderQuery) use ($startDate) {
                          $orderQuery->where('created_at', '>=', $startDate)
                                   ->where('status', '!=', Order::STATUS_CANCELLED);
                      });
            }])
            ->withSum(['orderItems as total_revenue' => function ($query) use ($startDate) {
                $query->select(DB::raw('SUM(quantity * price)'))
                      ->whereHas('order', function ($orderQuery) use ($startDate) {
                          $orderQuery->where('created_at', '>=', $startDate)
                                   ->where('status', '!=', Order::STATUS_CANCELLED);
                      });
            }], 'quantity')
            ->orderBy('total_sold', 'desc')
            ->limit(10)
            ->get();

        // Recent analytics data
        $dailyAnalytics = VendorAnalytics::where('vendor_id', $vendor->id)
            ->where('date', '>=', $startDate)
            ->orderBy('date')
            ->get();

        return view('vendor.analytics.index', compact(
            'vendor',
            'period',
            'revenueData',
            'productAnalytics',
            'customerAnalytics',
            'orderAnalytics',
            'topProducts',
            'dailyAnalytics'
        ));
    }

    public function export(Request $request)
    {
        $vendor = auth()->user()->vendor;
        $period = $request->get('period', '30');
        $startDate = now()->subDays($period);

        $data = [
            'vendor' => $vendor,
            'period' => $period,
            'start_date' => $startDate,
            'revenue_data' => $this->getRevenueAnalytics($vendor, $startDate),
            'product_analytics' => $this->getProductAnalytics($vendor, $startDate),
            'order_analytics' => $this->getOrderAnalytics($vendor, $startDate),
        ];

        return response()->json($data);
    }

    private function getRevenueAnalytics($vendor, $startDate)
    {
        $totalRevenue = $vendor->orders()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where('created_at', '>=', $startDate)
            ->sum('total_amount');

        $previousPeriodRevenue = $vendor->orders()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where('created_at', '>=', $startDate->copy()->subDays($startDate->diffInDays(now())))
            ->where('created_at', '<', $startDate)
            ->sum('total_amount');

        $revenueGrowth = $previousPeriodRevenue > 0 
            ? (($totalRevenue - $previousPeriodRevenue) / $previousPeriodRevenue) * 100 
            : 0;

        // Daily revenue breakdown
        $dailyRevenue = $vendor->orders()
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_amount) as revenue'),
                DB::raw('COUNT(*) as orders_count')
            )
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where('created_at', '>=', $startDate)
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'total_revenue' => $totalRevenue,
            'previous_period_revenue' => $previousPeriodRevenue,
            'revenue_growth' => $revenueGrowth,
            'daily_revenue' => $dailyRevenue,
            'average_order_value' => $vendor->orders()
                ->where('status', '!=', Order::STATUS_CANCELLED)
                ->where('created_at', '>=', $startDate)
                ->avg('total_amount') ?? 0,
        ];
    }

    private function getProductAnalytics($vendor, $startDate)
    {
        $totalProducts = $vendor->products()->count();
        $activeProducts = $vendor->products()->where('status', Product::STATUS_APPROVED)->count();
        $lowStockProducts = $vendor->products()
            ->where('track_inventory', true)
            ->where('stock_quantity', '<=', DB::raw('low_stock_threshold'))
            ->count();

        return [
            'total_products' => $totalProducts,
            'active_products' => $activeProducts,
            'low_stock_products' => $lowStockProducts,
            'products_added' => $vendor->products()
                ->where('created_at', '>=', $startDate)
                ->count(),
        ];
    }

    private function getCustomerAnalytics($vendor, $startDate)
    {
        $totalCustomers = $vendor->orders()
            ->distinct('user_id')
            ->count('user_id');

        $newCustomers = $vendor->orders()
            ->where('created_at', '>=', $startDate)
            ->whereNotExists(function ($query) use ($vendor, $startDate) {
                $query->select(DB::raw(1))
                      ->from('orders as prev_orders')
                      ->whereColumn('prev_orders.user_id', 'orders.user_id')
                      ->where('prev_orders.vendor_id', $vendor->id)
                      ->where('prev_orders.created_at', '<', $startDate);
            })
            ->distinct('user_id')
            ->count('user_id');

        $returningCustomers = $vendor->orders()
            ->where('created_at', '>=', $startDate)
            ->whereExists(function ($query) use ($vendor, $startDate) {
                $query->select(DB::raw(1))
                      ->from('orders as prev_orders')
                      ->whereColumn('prev_orders.user_id', 'orders.user_id')
                      ->where('prev_orders.vendor_id', $vendor->id)
                      ->where('prev_orders.created_at', '<', $startDate);
            })
            ->distinct('user_id')
            ->count('user_id');

        return [
            'total_customers' => $totalCustomers,
            'new_customers' => $newCustomers,
            'returning_customers' => $returningCustomers,
            'customer_retention_rate' => $totalCustomers > 0 
                ? ($returningCustomers / $totalCustomers) * 100 
                : 0,
        ];
    }

    private function getOrderAnalytics($vendor, $startDate)
    {
        $totalOrders = $vendor->orders()
            ->where('created_at', '>=', $startDate)
            ->count();

        $ordersByStatus = $vendor->orders()
            ->select('status', DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', $startDate)
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $averageProcessingTime = $vendor->orders()
            ->whereNotNull('shipped_at')
            ->where('created_at', '>=', $startDate)
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, shipped_at)) as avg_hours')
            ->value('avg_hours') ?? 0;

        return [
            'total_orders' => $totalOrders,
            'orders_by_status' => $ordersByStatus,
            'average_processing_time' => round($averageProcessingTime, 1),
            'fulfillment_rate' => $totalOrders > 0 
                ? (($ordersByStatus[Order::STATUS_DELIVERED] ?? 0) / $totalOrders) * 100 
                : 0,
        ];
    }
}
