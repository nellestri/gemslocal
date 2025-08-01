<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::with(['vendor', 'orderItems.product'])
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    public function show($id)
    {
        $order = Order::with(['vendor', 'orderItems.product'])
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'vendor_id' => 'required|exists:vendors,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'delivery_method' => 'required|in:pickup,delivery',
            'delivery_address' => 'required_if:delivery_method,delivery|string',
            'payment_method' => 'required|in:cod,gcash,bank_transfer',
            'notes' => 'nullable|string',
        ]);

        $totalAmount = 0;
        $deliveryFee = 0;

        // Calculate total amount
        foreach ($request->items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $totalAmount += $product->price * $item['quantity'];
        }

        // Add delivery fee if delivery method is selected
        if ($request->delivery_method === 'delivery') {
            $deliveryFee = 50; // Base delivery fee, can be calculated based on distance
            $totalAmount += $deliveryFee;
        }

        $order = Order::create([
            'user_id' => auth()->id(),
            'vendor_id' => $request->vendor_id,
            'order_number' => 'ORD-' . strtoupper(Str::random(8)),
            'status' => Order::STATUS_PENDING,
            'total_amount' => $totalAmount,
            'delivery_method' => $request->delivery_method,
            'delivery_fee' => $deliveryFee,
            'delivery_address' => $request->delivery_address,
            'payment_method' => $request->payment_method,
            'notes' => $request->notes,
        ]);

        // Create order items
        foreach ($request->items as $item) {
            $product = Product::findOrFail($item['product_id']);
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price' => $product->price,
                'total' => $product->price * $item['quantity'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order placed successfully',
            'data' => $order->load(['vendor', 'orderItems.product']),
        ], 201);
    }

    public function cancel(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $order = Order::where('user_id', auth()->id())
            ->where('status', Order::STATUS_PENDING)
            ->findOrFail($id);

        $order->update([
            'status' => Order::STATUS_CANCELLED,
            'cancelled_reason' => $request->reason,
            'cancelled_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Order cancelled successfully',
            'data' => $order,
        ]);
    }
}
