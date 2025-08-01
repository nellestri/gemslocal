<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Http\Requests\Vendor\StoreProductRequest;
use App\Http\Requests\Vendor\UpdateProductRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'vendor']);
    }

    public function index(Request $request)
    {
        $vendor = auth()->user()->vendor;
        
        $query = $vendor->products()->with(['images']);

        // Search
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Stock filter
        if ($request->filled('stock')) {
            if ($request->stock === 'low') {
                $query->where('stock_quantity', '<=', 5);
            } elseif ($request->stock === 'out') {
                $query->where('stock_quantity', 0);
            }
        }

        $products = $query->latest()->paginate(12);
        $categories = Product::CATEGORIES;

        return view('vendor.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Product::CATEGORIES;
        return view('vendor.products.create', compact('categories'));
    }

    public function store(StoreProductRequest $request)
    {
        $vendor = auth()->user()->vendor;
        
        $data = $request->validated();
        $data['user_id'] = auth()->id();
        $data['vendor_id'] = $vendor->id;
        $data['status'] = Product::STATUS_PENDING;
        $data['sku'] = $data['sku'] ?? $this->generateSku();

        // Handle tags
        if ($request->filled('tags')) {
            $data['tags'] = array_map('trim', explode(',', $request->tags));
        }

        $product = Product::create($data);

        // Handle image uploads
        if ($request->hasFile('images')) {
            $this->handleImageUploads($product, $request->file('images'));
        }

        return redirect()->route('vendor.products.index')
            ->with('success', 'Product created successfully. It will be visible after admin approval.');
    }

    public function show(Product $product)
    {
        $this->authorize('view', $product);
        
        $product->load(['images', 'reviews.user', 'orderItems']);
        
        return view('vendor.products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $this->authorize('update', $product);
        
        $categories = Product::CATEGORIES;
        return view('vendor.products.edit', compact('product', 'categories'));
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        $this->authorize('update', $product);

        $data = $request->validated();
        
        // Reset status to pending after update
        $data['status'] = Product::STATUS_PENDING;

        // Handle tags
        if ($request->filled('tags')) {
            $data['tags'] = array_map('trim', explode(',', $request->tags));
        }

        $product->update($data);

        // Handle image uploads
        if ($request->hasFile('images')) {
            $this->handleImageUploads($product, $request->file('images'));
        }

        // Handle image removal
        if ($request->filled('remove_images')) {
            $this->removeImages($product, $request->remove_images);
        }

        return redirect()->route('vendor.products.index')
            ->with('success', 'Product updated successfully. Changes will be visible after admin approval.');
    }

    public function destroy(Product $product)
    {
        $this->authorize('delete', $product);

        // Delete all images
        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->image_path);
            $image->delete();
        }

        $product->delete();

        return redirect()->route('vendor.products.index')
            ->with('success', 'Product deleted successfully.');
    }

    public function duplicate(Product $product)
    {
        $this->authorize('view', $product);

        $newProduct = $product->replicate();
        $newProduct->name = $product->name . ' (Copy)';
        $newProduct->sku = $this->generateSku();
        $newProduct->status = Product::STATUS_PENDING;
        $newProduct->save();

        // Duplicate images
        foreach ($product->images as $image) {
            $newImage = $image->replicate();
            $newImage->product_id = $newProduct->id;
            $newImage->save();
        }

        return redirect()->route('vendor.products.edit', $newProduct)
            ->with('success', 'Product duplicated successfully.');
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:delete,activate,deactivate',
            'products' => 'required|array',
            'products.*' => 'exists:products,id',
        ]);

        $vendor = auth()->user()->vendor;
        $products = Product::whereIn('id', $request->products)
            ->where('vendor_id', $vendor->id)
            ->get();

        switch ($request->action) {
            case 'delete':
                foreach ($products as $product) {
                    $this->authorize('delete', $product);
                    // Delete images
                    foreach ($product->images as $image) {
                        Storage::disk('public')->delete($image->image_path);
                        $image->delete();
                    }
                    $product->delete();
                }
                $message = 'Selected products deleted successfully.';
                break;

            case 'activate':
                $products->each(function ($product) {
                    $this->authorize('update', $product);
                    $product->update(['status' => Product::STATUS_PENDING]);
                });
                $message = 'Selected products activated successfully.';
                break;

            case 'deactivate':
                $products->each(function ($product) {
                    $this->authorize('update', $product);
                    $product->update(['status' => Product::STATUS_REJECTED]);
                });
                $message = 'Selected products deactivated successfully.';
                break;
        }

        return redirect()->route('vendor.products.index')
            ->with('success', $message);
    }

    private function handleImageUploads(Product $product, array $images)
    {
        $currentImageCount = $product->images()->count();
        $maxImages = 5;

        foreach ($images as $index => $image) {
            if ($currentImageCount >= $maxImages) {
                break;
            }

            $path = $image->store('products', 'public');
            
            ProductImage::create([
                'product_id' => $product->id,
                'image_path' => $path,
                'alt_text' => $product->name,
                'sort_order' => $currentImageCount + $index,
                'is_primary' => $currentImageCount === 0 && $index === 0,
            ]);

            $currentImageCount++;
        }
    }

    private function removeImages(Product $product, array $imageIds)
    {
        $images = $product->images()->whereIn('id', $imageIds)->get();
        
        foreach ($images as $image) {
            Storage::disk('public')->delete($image->image_path);
            $image->delete();
        }
    }

    private function generateSku()
    {
        do {
            $sku = 'PRD-' . strtoupper(Str::random(8));
        } while (Product::where('sku', $sku)->exists());

        return $sku;
    }
}
