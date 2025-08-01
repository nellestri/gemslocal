<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    const CATEGORIES = [
        'gems' => 'Gems & Jewelry',
        'handicraft' => 'Handicrafts',
        'food' => 'Food & Beverages',
        'souvenir' => 'Souvenirs',
        'clothing' => 'Clothing',
        'accessories' => 'Accessories',
        'home_decor' => 'Home Decor',
        'other' => 'Other',
    ];

    protected $fillable = [
        'user_id',
        'vendor_id',
        'name',
        'description',
        'category',
        'price',
        'stock_quantity',
        'images',
        'status',
        'is_featured',
        'is_pinned',
        'weight',
        'dimensions',
        'materials',
    ];

    protected $casts = [
        'images' => 'array',
        'price' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_pinned' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}
