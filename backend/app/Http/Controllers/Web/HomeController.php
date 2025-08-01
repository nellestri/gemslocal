<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\Event;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $featuredProducts = Product::with(['user', 'vendor'])
            ->where('status', Product::STATUS_APPROVED)
            ->where('is_featured', true)
            ->latest()
            ->limit(8)
            ->get();

        $pinnedProducts = Product::with(['user', 'vendor'])
            ->where('status', Product::STATUS_APPROVED)
            ->where('is_pinned', true)
            ->latest()
            ->limit(6)
            ->get();

        $categories = Product::CATEGORIES;
        $businessTypes = Vendor::BUSINESS_TYPES;

        $featuredVendors = Vendor::with('user')
            ->where('status', Vendor::STATUS_APPROVED)
            ->where('is_featured', true)
            ->latest()
            ->limit(6)
            ->get();

        $upcomingEvents = Event::where('is_active', true)
            ->where('start_date', '>', now())
            ->orderBy('start_date')
            ->limit(4)
            ->get();

        return view('web.home', compact(
            'featuredProducts',
            'pinnedProducts',
            'categories',
            'businessTypes',
            'featuredVendors',
            'upcomingEvents'
        ));
    }
}
