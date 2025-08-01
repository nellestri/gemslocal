<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $query = Vendor::with('user')
            ->where('status', Vendor::STATUS_APPROVED);

        // Business type filter
        if ($request->has('business_type')) {
            $query->where('business_type', $request->business_type);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('business_name', 'like', "%{$search}%")
                  ->orWhere('business_description', 'like', "%{$search}%");
            });
        }

        $vendors = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $vendors,
        ]);
    }

    public function show($id)
    {
        $vendor = Vendor::with(['user', 'products' => function ($query) {
            $query->where('status', 'approved');
        }])->where('status', Vendor::STATUS_APPROVED)->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $vendor,
        ]);
    }

    public function apply(Request $request)
    {
        $request->validate([
            'business_name' => 'required|string|max:255',
            'business_type' => 'required|string|in:' . implode(',', array_keys(Vendor::BUSINESS_TYPES)),
            'business_description' => 'required|string',
            'business_address' => 'required|string',
            'business_phone' => 'required|string|max:20',
            'business_email' => 'required|email',
            'business_permit' => 'nullable|string',
            'valid_id' => 'nullable|string',
            'opening_hours' => 'nullable|string',
            'closing_hours' => 'nullable|string',
        ]);

        $vendor = Vendor::create([
            'user_id' => auth()->id(),
            'business_name' => $request->business_name,
            'business_type' => $request->business_type,
            'business_description' => $request->business_description,
            'business_address' => $request->business_address,
            'business_phone' => $request->business_phone,
            'business_email' => $request->business_email,
            'business_permit' => $request->business_permit,
            'valid_id' => $request->valid_id,
            'opening_hours' => $request->opening_hours,
            'closing_hours' => $request->closing_hours,
            'status' => Vendor::STATUS_PENDING,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Vendor application submitted successfully',
            'data' => $vendor,
        ], 201);
    }
}
