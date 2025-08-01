<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\Event;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index()
    {
        $wishlists = auth()->user()->wishlists()->with('wishlistable')->latest()->paginate(12);
        return view('web.wishlist.index', compact('wishlists'));
    }

    public function toggle(Request $request)
    {
        $request->validate([
            'type' => 'required|in:product,vendor,event',
            'id' => 'required|integer',
        ]);

        $modelClass = match($request->type) {
            'product' => Product::class,
            'vendor' => Vendor::class,
            'event' => Event::class,
        };

        $model = $modelClass::findOrFail($request->id);

        $wishlist = Wishlist::where('user_id', auth()->id())
            ->where('wishlistable_type', $modelClass)
            ->where('wishlistable_id', $request->id)
            ->first();

        if ($wishlist) {
            $wishlist->delete();
            $inWishlist = false;
            $message = 'Removed from wishlist';
        } else {
            Wishlist::create([
                'user_id' => auth()->id(),
                'wishlistable_type' => $modelClass,
                'wishlistable_id' => $request->id,
            ]);
            $inWishlist = true;
            $message = 'Added to wishlist';
        }

        return response()->json([
            'success' => true,
            'in_wishlist' => $inWishlist,
            'message' => $message
        ]);
    }

    public function remove(Wishlist $wishlist)
    {
        // Ensure user can only remove their own wishlist items
        if ($wishlist->user_id !== auth()->id()) {
            abort(403);
        }

        $wishlist->delete();
        return back()->with('success', 'Item removed from wishlist.');
    }
}
