<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getWidgets(): array
    {
        return [
            \App\Filament\Widgets\StatsOverview::class,
            \App\Filament\Widgets\SalesChart::class,
            \App\Filament\Widgets\ProductsChart::class,
            \App\Filament\Widgets\LatestOrders::class,
            \App\Filament\Widgets\TopVendors::class,
        ];
    }
}
