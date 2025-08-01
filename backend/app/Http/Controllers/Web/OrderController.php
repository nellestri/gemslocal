<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['vendor', 'orderItems.product'])
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('web.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        // Ensure user can only view their own orders
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        $order->load(['vendor', 'orderItems.product']);
        return view('web.orders.show', compact('order'));
    }

    public function checkout()
    {
        $cartItems = session()->get('cart', []);
        
        if (empty($cartItems)) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        // Group items by vendor
        $vendorGroups = [];
        foreach ($cartItems as $item) {
            $vendorId = $item['vendor_id'] ?? 'no_vendor';
            if (!isset($vendorGroups[$vendorId])) {
                $vendorGroups[$vendorId] = [
                    'vendor_name' => $item['vendor_name'],
                    'items' => [],
                    'subtotal' => 0
                ];
            }
            $vendorGroups[$vendorId]['items'][] = $item;
            $vendorGroups[$vendorId]['subtotal'] += $item['price'] * $item['quantity'];
        }

        return view('web.orders.checkout', compact('vendorGroups'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'delivery_method' => 'required|in:pickup,delivery',
            'delivery_address' => 'required_if:delivery_method,delivery|string',
            'payment_method' => 'required|in:cod,gcash,bank_transfer',
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'notes' => 'nullable|string',
            'vendor_orders' => 'required|array',
            'vendor_orders.*.vendor_id' => 'required',
            'vendor_orders.*.items' => 'required|array',
        ]);

        $cartItems = session()->get('cart', []);
        
        if (empty($cartItems)) {
            return back()->with('error', 'Your cart is empty.');
        }

        $orders = [];

        foreach ($request->vendor_orders as $vendorOrder) {
            $vendorId = $vendorOrder['vendor_id'] === 'no_vendor' ? null : $vendorOrder['vendor_id'];
            $totalAmount = 0;
            $deliveryFee = 0;

            // Calculate total amount for this vendor
            foreach ($vendorOrder['items'] as $itemId) {
                if (isset($cartItems[$itemId])) {
                    $item = $cartItems[$itemId];
                    $totalAmount += $item['price'] * $item['quantity'];
                }
            }

            // Add delivery fee if delivery method is selected
            if ($request->delivery_method === 'delivery') {
                $deliveryFee = 50; // Base delivery fee
                $totalAmount += $deliveryFee;
            }

            // Handle payment proof upload
            $paymentProof = null;
            if ($request->hasFile('payment_proof')) {
                $paymentProof = $request->file('payment_proof')->store('payment-proofs', 'private');
            }

            // Create order
            $order = Order::create([
                'user_id' => auth()->id(),
                'vendor_id' => $vendorId,
                'order_number' => 'ORD-' . strtoupper(Str::random(8)),
                'status' => Order::STATUS_PENDING,
                'total_amount' => $totalAmount,
                'delivery_method' => $request->delivery_method,
                'delivery_fee' => $deliveryFee,
                'delivery_address' => $request->delivery_address,
                'payment_method' => $request->payment_method,
                'payment_proof' => $paymentProof,
                'notes' => $request->notes,
            ]);

            // Create order items
            foreach ($vendorOrder['items'] as $itemId) {
                if (isset($cartItems[$itemId])) {
                    $item = $cartItems[$itemId];
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item['id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'total' => $item['price'] * $item['quantity'],
                    ]);

                    // Update product stock
                    $product = Product::find($item['id']);
                    if ($product) {
                        $product->decrement('stock_quantity', $item['quantity']);
                    }
                }
            }

            $orders[] = $order;
        }

        // Clear cart
        session()->forget('cart');

        return redirect()->route('orders.index')->with('success', 'Orders placed successfully!');
    }

    public function cancel(Request $request, Order $order)
    {
        // Ensure user can only cancel their own orders
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if ($order->status !== Order::STATUS_PENDING) {
            return back()->with('error', 'Only pending orders can be cancelled.');
        }

        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $order->update([
            'status' => Order::STATUS_CANCELLED,
            'cancelled_reason' => $request->reason,
            'cancelled_at' => now(),
        ]);

        // Restore product stock
        foreach ($order->orderItems as $item) {
            $item->product->increment('stock_quantity', $item->quantity);
        }

        return back()->with('success', 'Order cancelled successfully.');
    }
}
