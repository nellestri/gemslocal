<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\Vendor;
use App\Models\Product;
use App\Models\Order;
use App\Models\Event;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $todaysSales = Order::whereDate('created_at', today())
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');

        $totalRevenue = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');

        return [
            Stat::make('Total Users', User::count())
                ->description('Registered users')
                ->descriptionIcon('heroicon-m-users')
                ->color('success'),

            Stat::make('Active Vendors', Vendor::where('status', Vendor::STATUS_APPROVED)->count())
                ->description('Approved vendors')
                ->descriptionIcon('heroicon-m-building-storefront')
                ->color('info'),

            Stat::make('Pending Applications', Vendor::where('status', Vendor::STATUS_PENDING)->count())
                ->description('Awaiting approval')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('Total Products', Product::where('status', Product::STATUS_APPROVED)->count())
                ->description('Approved products')
                ->descriptionIcon('heroicon-m-cube')
                ->color('primary'),

            Stat::make('Pending Products', Product::where('status', Product::STATUS_PENDING)->count())
                ->description('Awaiting approval')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning'),

            Stat::make('Total Orders', Order::count())
                ->description('All time orders')
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color('success'),

            Stat::make("Today's Sales", '₱' . number_format($todaysSales, 2))
                ->description('Sales today')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Total Revenue', '₱' . number_format($totalRevenue, 2))
                ->description('All time revenue')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success'),

            Stat::make('Active Events', Event::where('is_active', true)->count())
                ->description('Current events')
                ->descriptionIcon('heroicon-m-calendar')
                ->color('info'),
        ];
    }
}
