<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorSettings extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'vacation_mode',
        'vacation_message',
        'vacation_start',
        'vacation_end',
        'auto_approve_orders',
        'processing_time_days',
        'email_notifications',
        'sms_notifications',
        'notification_preferences',
        'minimum_order_amount',
        'allow_cod',
        'allow_online_payment',
        'terms_and_conditions',
        'return_policy',
    ];

    protected $casts = [
        'vacation_mode' => 'boolean',
        'auto_approve_orders' => 'boolean',
        'email_notifications' => 'boolean',
        'sms_notifications' => 'boolean',
        'allow_cod' => 'boolean',
        'allow_online_payment' => 'boolean',
        'vacation_start' => 'date',
        'vacation_end' => 'date',
        'notification_preferences' => 'array',
        'minimum_order_amount' => 'decimal:2',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function isOnVacation()
    {
        if (!$this->vacation_mode) {
            return false;
        }

        $now = now()->toDateString();
        return (!$this->vacation_start || $now >= $this->vacation_start) &&
               (!$this->vacation_end || $now <= $this->vacation_end);
    }
}
