<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\VendorNotification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->middleware(['auth', 'vendor']);
        $this->notificationService = $notificationService;
    }

    public function index(Request $request)
    {
        $vendor = auth()->user()->vendor;
        
        $query = Order::with(['user', 'orderItems.product'])
            ->where('vendor_id', $vendor->id);

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Date range filter
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('tracking_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                               ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $orders = $query->latest()->paginate(15);

        // Status counts for tabs
        $statusCounts = [
            'all' => Order::where('vendor_id', $vendor->id)->count(),
            'pending' => Order::where('vendor_id', $vendor->id)->where('status', Order::STATUS_PENDING)->count(),
            'confirmed' => Order::where('vendor_id', $vendor->id)->where('status', Order::STATUS_CONFIRMED)->count(),
            'shipped' => Order::where('vendor_id', $vendor->id)->where('status', Order::STATUS_SHIPPED)->count(),
            'delivered' => Order::where('vendor_id', $vendor->id)->where('status', Order::STATUS_DELIVERED)->count(),
            'cancelled' => Order::where('vendor_id', $vendor->id)->where('status', Order::STATUS_CANCELLED)->count(),
        ];

        return view('vendor.orders.index', compact('orders', 'statusCounts'));
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);
        
        $order->load(['user', 'orderItems.product.images']);
        
        return view('vendor.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $this->authorize('update', $order);

        $request->validate([
            'status' => 'required|in:confirmed,shipped,delivered',
            'tracking_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'estimated_delivery' => 'nullable|date|after:today',
        ]);

        $oldStatus = $order->status;
        $newStatus = $request->status;

        // Validate status transition
        $validTransitions = [
            Order::STATUS_PENDING => [Order::STATUS_CONFIRMED],
            Order::STATUS_CONFIRMED => [Order::STATUS_SHIPPED],
            Order::STATUS_SHIPPED => [Order::STATUS_DELIVERED],
        ];

        if (!isset($validTransitions[$oldStatus]) || !in_array($newStatus, $validTransitions[$oldStatus])) {
            return back()->with('error', 'Invalid status transition.');
        }

        DB::transaction(function () use ($order, $request, $oldStatus, $newStatus) {
            // Update order
            $updateData = [
                'status' => $newStatus,
                'notes' => $request->notes ? ($order->notes . "\n" . $request->notes) : $order->notes,
            ];

            // Add timestamps for specific statuses
            if ($newStatus === Order::STATUS_SHIPPED) {
                $updateData['shipped_at'] = now();
                $updateData['tracking_number'] = $request->tracking_number;
            } elseif ($newStatus === Order::STATUS_DELIVERED) {
                $updateData['delivered_at'] = now();
            }

            // Update status history
            $statusHistory = $order->status_history ?? [];
            $statusHistory[] = [
                'status' => $newStatus,
                'timestamp' => now()->toISOString(),
                'notes' => $request->notes,
                'updated_by' => auth()->user()->name,
            ];
            $updateData['status_history'] = $statusHistory;

            $order->update($updateData);

            // Send notification to customer
            $this->notificationService->sendOrderStatusNotification($order, $oldStatus, $newStatus);

            // Create vendor notification record
            VendorNotification::create([
                'vendor_id' => $order->vendor_id,
                'type' => 'order_status_updated',
                'title' => 'Order Status Updated',
                'message' => "Order #{$order->order_number} status changed to " . ucfirst($newStatus),
                'data' => [
                    'order_id' => $order->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                ],
                'action_url' => route('vendor.orders.show', $order),
            ]);
        });

        return back()->with('success', 'Order status updated successfully.');
    }

    public function printInvoice(Order $order)
    {
        $this->authorize('view', $order);
        
        $order->load(['user', 'orderItems.product', 'vendor']);
        
        return view('vendor.orders.invoice', compact('order'));
    }

    public function printPackingSlip(Order $order)
    {
        $this->authorize('view', $order);
        
        $order->load(['user', 'orderItems.product']);
        
        return view('vendor.orders.packing-slip', compact('order'));
    }

    public function bulkUpdateStatus(Request $request)
    {
        $request->validate([
            'orders' => 'required|array',
            'orders.*' => 'exists:orders,id',
            'status' => 'required|in:confirmed,shipped,delivered',
        ]);

        $vendor = auth()->user()->vendor;
        $orders = Order::whereIn('id', $request->orders)
            ->where('vendor_id', $vendor->id)
            ->get();

        $updated = 0;
        foreach ($orders as $order) {
            if ($this->canUpdateToStatus($order, $request->status)) {
                $order->update(['status' => $request->status]);
                $updated++;
            }
        }

        return back()->with('success', "Updated {$updated} orders successfully.");
    }

    private function canUpdateToStatus(Order $order, string $newStatus): bool
    {
        $validTransitions = [
            Order::STATUS_PENDING => [Order::STATUS_CONFIRMED],
            Order::STATUS_CONFIRMED => [Order::STATUS_SHIPPED],
            Order::STATUS_SHIPPED => [Order::STATUS_DELIVERED],
        ];

        return isset($validTransitions[$order->status]) && 
               in_array($newStatus, $validTransitions[$order->status]);
    }

    private function authorizeVendorOrder(Order $order)
    {
        if ($order->vendor_id !== auth()->user()->vendor->id) {
            abort(403, 'Unauthorized access to this order.');
        }
    }
}
