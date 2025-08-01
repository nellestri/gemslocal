<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $query = Vendor::with(['user', 'products'])
            ->where('status', Vendor::STATUS_APPROVED);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('business_name', 'like', "%{$search}%")
                  ->orWhere('business_description', 'like', "%{$search}%");
            });
        }

        // Business type filter
        if ($request->filled('business_type')) {
            $query->where('business_type', $request->business_type);
        }

        // Featured first
        $query->orderBy('is_featured', 'desc')->latest();

        $vendors = $query->paginate(12);
        $businessTypes = Vendor::BUSINESS_TYPES;

        return view('web.vendors.index', compact('vendors', 'businessTypes'));
    }

    public function show(Vendor $vendor)
    {
        $vendor->load(['user', 'products' => function ($query) {
            $query->where('status', 'approved')->latest();
        }, 'reviews.user']);

        return view('web.vendors.show', compact('vendor'));
    }

    public function apply()
    {
        // Redirect if user is already a vendor
        if (auth()->user()->vendor) {
            return redirect()->route('dashboard')->with('info', 'You already have a vendor application.');
        }

        $businessTypes = Vendor::BUSINESS_TYPES;
        return view('web.vendors.apply', compact('businessTypes'));
    }

    public function storeApplication(Request $request)
    {
        $request->validate([
            'business_name' => 'required|string|max:255',
            'business_type' => 'required|string|in:' . implode(',', array_keys(Vendor::BUSINESS_TYPES)),
            'business_description' => 'required|string',
            'business_address' => 'required|string',
            'business_phone' => 'required|string|max:20',
            'business_email' => 'required|email',
            'business_permit' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'valid_id' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'opening_hours' => 'nullable|string',
            'closing_hours' => 'nullable|string',
        ]);

        // Check if user already has a vendor application
        if (auth()->user()->vendor) {
            return back()->with('error', 'You already have a vendor application.');
        }

        $data = $request->only([
            'business_name', 'business_type', 'business_description',
            'business_address', 'business_phone', 'business_email',
            'opening_hours', 'closing_hours'
        ]);

        $data['user_id'] = auth()->id();
        $data['status'] = Vendor::STATUS_PENDING;

        // Handle file uploads
        if ($request->hasFile('business_permit')) {
            $data['business_permit'] = $request->file('business_permit')->store('vendor-documents', 'private');
        }

        if ($request->hasFile('valid_id')) {
            $data['valid_id'] = $request->file('valid_id')->store('vendor-documents', 'private');
        }

        Vendor::create($data);

        return redirect()->route('dashboard')->with('success', 'Vendor application submitted successfully. We will review it within 24-48 hours.');
    }
}
