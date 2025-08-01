<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Widgets\ChartWidget;

class ProductsChart extends ChartWidget
{
    protected static ?string $heading = 'Products by Category';

    protected static ?int $sort = 5;

    protected function getData(): array
    {
        $categories = Product::CATEGORIES;
        $data = [];
        $labels = [];
        $colors = [
            '#FF6384',
            '#36A2EB',
            '#FFCE56',
            '#4BC0C0',
            '#9966FF',
            '#FF9F40',
            '#FF6384',
            '#C9CBCF',
        ];

        foreach ($categories as $key => $category) {
            $count = Product::where('category', $key)
                ->where('status', Product::STATUS_APPROVED)
                ->count();
            
            if ($count > 0) {
                $data[] = $count;
                $labels[] = $category;
            }
        }

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => array_slice($colors, 0, count($data)),
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
