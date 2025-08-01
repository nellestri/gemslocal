<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorApplication extends Model
{
    use HasFactory;

    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'business_name',
        'business_type',
        'business_description',
        'business_address',
        'business_phone',
        'business_email',
        'operating_hours',
        'business_permit_path',
        'valid_id_path',
        'status',
        'rejection_reason',
        'reviewed_at',
        'reviewed_by',
    ];

    protected $casts = [
        'operating_hours' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function getBusinessPermitUrlAttribute()
    {
        return $this->business_permit_path ? asset('storage/' . $this->business_permit_path) : null;
    }

    public function getValidIdUrlAttribute()
    {
        return $this->valid_id_path ? asset('storage/' . $this->valid_id_path) : null;
    }
}
