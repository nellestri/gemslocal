<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['user', 'vendor', 'reviews'])
            ->where('status', Product::STATUS_APPROVED);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Price range
        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        // Business type filter
        if ($request->filled('business_type')) {
            $query->whereHas('vendor', function ($q) use ($request) {
                $q->where('business_type', $request->business_type);
            });
        }

        // Sorting
        $sortBy = $request->get('sort', 'latest');
        switch ($sortBy) {
            case 'price_low':
                $query->orderBy('price', 'asc');
                break;
            case 'price_high':
                $query->orderBy('price', 'desc');
                break;
            case 'popular':
                $query->withCount('reviews')->orderBy('reviews_count', 'desc');
                break;
            default:
                $query->latest();
        }

        // Featured first
        $query->orderBy('is_featured', 'desc')->orderBy('is_pinned', 'desc');

        $products = $query->paginate(12);

        $categories = Product::CATEGORIES;
        $businessTypes = \App\Models\Vendor::BUSINESS_TYPES;

        return view('web.products.index', compact('products', 'categories', 'businessTypes'));
    }

    public function show(Product $product)
    {
        $product->load(['user', 'vendor', 'reviews.user']);

        // Related products
        $relatedProducts = Product::with(['user', 'vendor'])
            ->where('status', Product::STATUS_APPROVED)
            ->where('category', $product->category)
            ->where('id', '!=', $product->id)
            ->limit(4)
            ->get();

        // Check if user has this in wishlist
        $inWishlist = false;
        if (auth()->check()) {
            $inWishlist = auth()->user()->wishlists()
                ->where('wishlistable_type', Product::class)
                ->where('wishlistable_id', $product->id)
                ->exists();
        }

        return view('web.products.show', compact('product', 'relatedProducts', 'inWishlist'));
    }

    public function addReview(Request $request, Product $product)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        // Check if user already reviewed this product
        $existingReview = Review::where('user_id', auth()->id())
            ->where('product_id', $product->id)
            ->first();

        if ($existingReview) {
            return back()->with('error', 'You have already reviewed this product.');
        }

        Review::create([
            'user_id' => auth()->id(),
            'product_id' => $product->id,
            'vendor_id' => $product->vendor_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'is_approved' => false, // Admin approval required
        ]);

        return back()->with('success', 'Review submitted successfully. It will be visible after admin approval.');
    }
}
