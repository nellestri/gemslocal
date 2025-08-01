<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use HasFactory, SoftDeletes;

    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    const BUSINESS_TYPES = [
        'coffee_shop' => 'Coffee Shop',
        'bakeshop' => 'Bakeshop',
        'resort' => 'Beach/Resort',
        'restaurant' => 'Restaurant',
        'handicraft' => 'Handicraft',
        'gems' => 'Gems & Jewelry',
        'souvenir' => 'Souvenir Shop',
        'tour_guide' => 'Tour Guide',
        'other' => 'Other',
    ];

    protected $fillable = [
        'user_id',
        'business_name',
        'business_type',
        'business_description',
        'business_address',
        'business_phone',
        'business_email',
        'business_permit',
        'valid_id',
        'status',
        'opening_hours',
        'closing_hours',
        'is_featured',
        'subscription_expires_at',
        'logo',
        'banner',
        'operating_hours',
        'rating',
        'total_reviews',
        'is_verified',
        'total_sales',
        'total_revenue',
        'last_active_at',
        'social_links',
        'business_license',
        'license_expiry',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_verified' => 'boolean',
        'subscription_expires_at' => 'datetime',
        'last_active_at' => 'datetime',
        'license_expiry' => 'date',
        'operating_hours' => 'array',
        'social_links' => 'array',
        'rating' => 'decimal:2',
        'total_revenue' => 'decimal:2',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function reviews()
    {
        return $this->hasMany(VendorReview::class);
    }

    public function settings()
    {
        return $this->hasOne(VendorSettings::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(VendorSubscription::class);
    }

    public function notifications()
    {
        return $this->hasMany(VendorNotification::class);
    }

    public function analytics()
    {
        return $this->hasMany(VendorAnalytics::class);
    }

    public function badges()
    {
        return $this->belongsToMany(VendorBadge::class, 'vendor_badge_assignments')
                    ->withPivot(['earned_at', 'expires_at', 'is_active'])
                    ->withTimestamps();
    }

    public function pinRequests()
    {
        return $this->hasMany(ProductPinRequest::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeByBusinessType($query, $type)
    {
        return $query->where('business_type', $type);
    }

    // Accessors & Mutators
    public function getAverageRatingAttribute()
    {
        return $this->reviews()->where('is_approved', true)->avg('rating') ?? 0;
    }

    public function getActiveProductsCountAttribute()
    {
        return $this->products()->where('status', Product::STATUS_APPROVED)->count();
    }

    public function getIsSubscriptionActiveAttribute()
    {
        return !$this->subscription_expires_at || $this->subscription_expires_at->isFuture();
    }

    public function getLogoUrlAttribute()
    {
        return $this->logo ? asset('storage/' . $this->logo) : asset('images/default-vendor-logo.png');
    }

    public function getBannerUrlAttribute()
    {
        return $this->banner ? asset('storage/' . $this->banner) : asset('images/default-vendor-banner.jpg');
    }

    // Methods
    public function isOpen()
    {
        if (!$this->operating_hours) {
            return true; // Assume open if no hours set
        }

        $currentDay = strtolower(now()->format('l'));
        $currentTime = now()->format('H:i');

        if (!isset($this->operating_hours[$currentDay])) {
            return false;
        }

        $hours = $this->operating_hours[$currentDay];
        return $currentTime >= $hours['open'] && $currentTime <= $hours['close'];
    }

    public function updateRating()
    {
        $avgRating = $this->reviews()->where('is_approved', true)->avg('rating');
        $totalReviews = $this->reviews()->where('is_approved', true)->count();

        $this->update([
            'rating' => $avgRating ?? 0,
            'total_reviews' => $totalReviews,
        ]);
    }

    public function canReceiveOrders()
    {
        return $this->status === self::STATUS_APPROVED && 
               $this->is_subscription_active && 
               !$this->settings?->vacation_mode;
    }

    public function getTotalEarnings($period = null)
    {
        $query = $this->orders()->where('status', '!=', Order::STATUS_CANCELLED);
        
        if ($period) {
            $query->where('created_at', '>=', now()->sub($period));
        }
        
        return $query->sum('total_amount');
    }
}
