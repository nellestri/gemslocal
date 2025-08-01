<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\VendorController;
use App\Http\Controllers\Web\CartController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\WishlistController;
use App\Http\Controllers\Web\EventController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\DashboardController;

// Vendor Controllers
use App\Http\Controllers\Vendor\DashboardController as VendorDashboardController;
use App\Http\Controllers\Vendor\ProductController as VendorProductController;
use App\Http\Controllers\Vendor\OrderController as VendorOrderController;
use App\Http\Controllers\Vendor\ProfileController as VendorProfileController;
use App\Http\Controllers\Vendor\AnalyticsController as VendorAnalyticsController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::get('/', [HomeController::class, 'index'])->name('home');

// Products
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

// Vendors
Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');
Route::get('/vendors/{vendor}', [VendorController::class, 'show'])->name('vendors.show');

// Events
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');

// Authentication required routes
Route::middleware(['auth'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Cart
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
    Route::put('/cart/update/{product}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/remove/{product}', [CartController::class, 'remove'])->name('cart.remove');
    Route::delete('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');

    // Orders
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/checkout', [OrderController::class, 'checkout'])->name('orders.checkout');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::put('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    // Wishlist
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::delete('/wishlist/{wishlist}', [WishlistController::class, 'remove'])->name('wishlist.remove');

    // Messages
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{user}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{user}', [MessageController::class, 'store'])->name('messages.store');

    // Events (authenticated actions)
    Route::post('/events/{event}/book', [EventController::class, 'book'])->name('events.book');

    // Product reviews
    Route::post('/products/{product}/reviews', [ProductController::class, 'addReview'])->name('products.reviews.store');

    // Vendor application
    Route::get('/become-vendor', [VendorController::class, 'apply'])->name('vendors.apply');
    Route::post('/become-vendor', [VendorController::class, 'storeApplication'])->name('vendors.apply.store');
});

// Vendor routes
Route::middleware(['auth', 'vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [VendorDashboardController::class, 'index'])->name('dashboard');

    // Products
    Route::resource('products', VendorProductController::class);
    Route::post('/products/{product}/request-pin', [VendorProductController::class, 'requestPin'])->name('products.request-pin');

    // Orders
    Route::get('/orders', [VendorOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [VendorOrderController::class, 'show'])->name('orders.show');
    Route::put('/orders/{order}/status', [VendorOrderController::class, 'updateStatus'])->name('orders.update-status');
    Route::get('/orders/{order}/print', [VendorOrderController::class, 'printOrder'])->name('orders.print');

    // Profile
    Route::get('/profile', [VendorProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [VendorProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [VendorProfileController::class, 'update'])->name('profile.update');
    Route::get('/subscription', [VendorProfileController::class, 'subscription'])->name('profile.subscription');
    Route::post('/subscription/payment', [VendorProfileController::class, 'submitPaymentProof'])->name('profile.subscription.payment');

    // Analytics
    Route::get('/analytics', [VendorAnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/export', [VendorAnalyticsController::class, 'export'])->name('analytics.export');
});

require __DIR__.'/auth.php';
