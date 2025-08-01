<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorSubscription;
use App\Http\Requests\Vendor\UpdateProfileRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'vendor']);
    }

    public function show()
    {
        $vendor = auth()->user()->vendor;
        $vendor->load(['settings', 'subscriptions' => function ($query) {
            $query->latest();
        }]);
        
        $businessTypes = \App\Models\Vendor::BUSINESS_TYPES;
        
        return view('vendor.profile.show', compact('vendor', 'businessTypes'));
    }

    public function edit()
    {
        $vendor = auth()->user()->vendor;
        $businessTypes = \App\Models\Vendor::BUSINESS_TYPES;
        
        return view('vendor.profile.edit', compact('vendor', 'businessTypes'));
    }

    public function update(UpdateProfileRequest $request)
    {
        $vendor = auth()->user()->vendor;
        $data = $request->validated();

        // Handle logo upload
        if ($request->hasFile('logo')) {
            if ($vendor->logo) {
                Storage::disk('public')->delete($vendor->logo);
            }
            $data['logo'] = $request->file('logo')->store('vendor-logos', 'public');
        }

        // Handle banner upload
        if ($request->hasFile('banner')) {
            if ($vendor->banner) {
                Storage::disk('public')->delete($vendor->banner);
            }
            $data['banner'] = $request->file('banner')->store('vendor-banners', 'public');
        }

        // Handle business license upload
        if ($request->hasFile('business_license')) {
            if ($vendor->business_license) {
                Storage::disk('private')->delete($vendor->business_license);
            }
            $data['business_license'] = $request->file('business_license')->store('business-licenses', 'private');
        }

        // Handle operating hours
        if ($request->filled('operating_hours')) {
            $data['operating_hours'] = $request->operating_hours;
        }

        // Handle social links
        if ($request->filled('social_links')) {
            $data['social_links'] = array_filter($request->social_links);
        }

        $vendor->update($data);

        return redirect()->route('vendor.profile.show')
            ->with('success', 'Profile updated successfully.');
    }

    public function settings()
    {
        $vendor = auth()->user()->vendor;
        $settings = $vendor->settings ?? new \App\Models\VendorSettings();
        
        return view('vendor.profile.settings', compact('vendor', 'settings'));
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'vacation_mode' => 'boolean',
            'vacation_message' => 'nullable|string|max:500',
            'vacation_start' => 'nullable|date',
            'vacation_end' => 'nullable|date|after:vacation_start',
            'auto_approve_orders' => 'boolean',
            'processing_time_days' => 'integer|min:1|max:30',
            'email_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
            'minimum_order_amount' => 'numeric|min:0',
            'allow_cod' => 'boolean',
            'allow_online_payment' => 'boolean',
            'terms_and_conditions' => 'nullable|string',
            'return_policy' => 'nullable|string',
        ]);

        $vendor = auth()->user()->vendor;
        
        $vendor->settings()->updateOrCreate(
            ['vendor_id' => $vendor->id],
            $request->only([
                'vacation_mode', 'vacation_message', 'vacation_start', 'vacation_end',
                'auto_approve_orders', 'processing_time_days', 'email_notifications',
                'sms_notifications', 'minimum_order_amount', 'allow_cod',
                'allow_online_payment', 'terms_and_conditions', 'return_policy'
            ])
        );

        return back()->with('success', 'Settings updated successfully.');
    }

    public function subscription()
    {
        $vendor = auth()->user()->vendor;
        $currentSubscription = $vendor->subscriptions()
            ->where('status', 'active')
            ->first();
        
        $subscriptionHistory = $vendor->subscriptions()
            ->latest()
            ->paginate(10);
        
        return view('vendor.profile.subscription', compact('vendor', 'currentSubscription', 'subscriptionHistory'));
    }

    public function submitPaymentProof(Request $request)
    {
        $request->validate([
            'plan_type' => 'required|in:monthly,quarterly,yearly',
            'payment_method' => 'required|in:gcash,bank_transfer,cash',
            'payment_reference' => 'required|string|max:255',
            'payment_proof' => 'required|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $vendor = auth()->user()->vendor;

        // Calculate subscription period
        $startsAt = now();
        $expiresAt = match($request->plan_type) {
            'monthly' => $startsAt->copy()->addMonth(),
            'quarterly' => $startsAt->copy()->addMonths(3),
            'yearly' => $startsAt->copy()->addYear(),
        };

        $paymentProofPath = $request->file('payment_proof')->store('payment-proofs', 'private');

        VendorSubscription::create([
            'vendor_id' => $vendor->id,
            'plan_type' => $request->plan_type,
            'amount' => $request->amount,
            'payment_method' => $request->payment_method,
            'payment_reference' => $request->payment_reference,
            'payment_proof_path' => $paymentProofPath,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'notes' => $request->notes,
        ]);

        // Notify admin
        \App\Models\Notification::create([
            'user_id' => 1, // Admin
            'title' => 'New Subscription Payment',
            'message' => "{$vendor->business_name} submitted payment proof for {$request->plan_type} subscription",
            'type' => 'info',
            'data' => [
                'vendor_id' => $vendor->id,
                'plan_type' => $request->plan_type,
                'amount' => $request->amount,
                'action' => 'subscription_payment'
            ]
        ]);

        return back()->with('success', 'Payment proof submitted successfully. We will verify it within 24 hours.');
    }
}
