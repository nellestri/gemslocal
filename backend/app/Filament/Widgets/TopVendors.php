<?php

namespace App\Filament\Widgets;

use App\Models\Vendor;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopVendors extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Vendor::query()
                    ->with(['user'])
                    ->withCount('orders')
                    ->where('status', Vendor::STATUS_APPROVED)
                    ->orderBy('orders_count', 'desc')
                    ->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('business_name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Owner'),
                Tables\Columns\BadgeColumn::make('business_type')
                    ->formatStateUsing(fn (string $state): string => Vendor::BUSINESS_TYPES[$state] ?? $state),
                Tables\Columns\TextColumn::make('orders_count')
                    ->label('Total Orders')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_featured')
                    ->boolean()
                    ->label('Featured'),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->url(fn (Vendor $record): string => route('filament.admin.resources.vendors.view', $record))
                    ->icon('heroicon-m-eye'),
            ]);
    }
}
