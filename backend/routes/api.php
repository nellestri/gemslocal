<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\OrderController;
use App\Http\Controllers\Web\EventController;
use App\Http\Controllers\API\ReviewController;
use App\Http\Controllers\API\UploadController;
use App\Http\Controllers\API\VendorController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\WishlistController;
use App\Http\Controllers\API\NotificationController;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Public product and vendor routes
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/vendors', [VendorController::class, 'index']);
Route::get('/vendors/{id}', [VendorController::class, 'show']);
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('/resend-verification', [AuthController::class, 'resendVerification']);

    // Upload routes
    Route::post('/upload/image', [UploadController::class, 'uploadImage']);
    Route::post('/upload/images', [UploadController::class, 'uploadMultipleImages']);
    Route::delete('/upload/image', [UploadController::class, 'deleteImage']);

    // Notification routes
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
    Route::post('/notifications/register-token', [NotificationController::class, 'registerToken']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'getUnreadCount']);

    // Order routes
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::put('/orders/{id}/cancel', [OrderController::class, 'cancel']);

    // Wishlist routes
    Route::get('/wishlist', [WishlistController::class, 'index']);
    Route::post('/wishlist', [WishlistController::class, 'store']);
    Route::delete('/wishlist/{id}', [WishlistController::class, 'destroy']);

    // Review routes
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::put('/reviews/{id}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);

    // Message routes
    Route::get('/messages', [MessageController::class, 'index']);
    Route::post('/messages', [MessageController::class, 'store']);
    Route::get('/messages/{userId}', [MessageController::class, 'conversation']);
    Route::put('/messages/{id}/read', [MessageController::class, 'markAsRead']);

    // Event booking routes
    Route::post('/events/{id}/book', [EventController::class, 'book']);
    Route::get('/event-bookings', [EventController::class, 'myBookings']);
    Route::put('/event-bookings/{id}/cancel', [EventController::class, 'cancelBooking']);

    // Vendor application routes
    Route::post('/vendor-application', [VendorController::class, 'applyAsVendor']);
    Route::get('/vendor-application/status', [VendorController::class, 'applicationStatus']);

    // Vendor-only routes
    Route::middleware('vendor')->group(function () {
        Route::get('/vendor/dashboard', [VendorController::class, 'dashboard']);
        Route::get('/vendor/products', [ProductController::class, 'vendorProducts']);
        Route::post('/vendor/products', [ProductController::class, 'store']);
        Route::put('/vendor/products/{id}', [ProductController::class, 'update']);
        Route::delete('/vendor/products/{id}', [ProductController::class, 'destroy']);
        Route::get('/vendor/orders', [OrderController::class, 'vendorOrders']);
        Route::put('/vendor/orders/{id}/status', [OrderController::class, 'updateStatus']);
        Route::get('/vendor/analytics', [VendorController::class, 'analytics']);
    });
});
