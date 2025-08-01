<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationGroup = 'Order Management';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Order Information')
                    ->schema([
                        Forms\Components\TextInput::make('order_number')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('user_id')
                            ->label('Customer')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('vendor_id')
                            ->label('Vendor')
                            ->relationship('vendor', 'business_name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->options([
                                Order::STATUS_PENDING => 'Pending',
                                Order::STATUS_CONFIRMED => 'Confirmed',
                                Order::STATUS_SHIPPED => 'Shipped',
                                Order::STATUS_DELIVERED => 'Delivered',
                                Order::STATUS_CANCELLED => 'Cancelled',
                            ])
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Delivery Information')
                    ->schema([
                        Forms\Components\Select::make('delivery_method')
                            ->options([
                                Order::DELIVERY_PICKUP => 'Pickup',
                                Order::DELIVERY_DELIVERY => 'Delivery',
                            ])
                            ->required(),
                        Forms\Components\Textarea::make('delivery_address')
                            ->rows(2),
                        Forms\Components\TextInput::make('delivery_fee')
                            ->numeric()
                            ->prefix('₱'),
                    ])->columns(2),

                Forms\Components\Section::make('Payment Information')
                    ->schema([
                        Forms\Components\Select::make('payment_method')
                            ->options([
                                Order::PAYMENT_COD => 'Cash on Delivery',
                                Order::PAYMENT_GCASH => 'GCash',
                                Order::PAYMENT_BANK => 'Bank Transfer',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('total_amount')
                            ->numeric()
                            ->prefix('₱')
                            ->required(),
                        Forms\Components\FileUpload::make('payment_proof')
                            ->directory('payment-proofs')
                            ->visibility('private'),
                    ])->columns(2),

                Forms\Components\Section::make('Additional Information')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->rows(2),
                        Forms\Components\Textarea::make('cancelled_reason')
                            ->rows(2)
                            ->visible(fn (Forms\Get $get) => $get('status') === Order::STATUS_CANCELLED),
                        Forms\Components\DateTimePicker::make('cancelled_at')
                            ->visible(fn (Forms\Get $get) => $get('status') === Order::STATUS_CANCELLED),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Customer')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('vendor.business_name')
                    ->label('Vendor')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => Order::STATUS_PENDING,
                        'info' => Order::STATUS_CONFIRMED,
                        'primary' => Order::STATUS_SHIPPED,
                        'success' => Order::STATUS_DELIVERED,
                        'danger' => Order::STATUS_CANCELLED,
                    ]),
                Tables\Columns\TextColumn::make('total_amount')
                    ->money('PHP')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('delivery_method')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Order::DELIVERY_PICKUP => 'Pickup',
                        Order::DELIVERY_DELIVERY => 'Delivery',
                    })
                    ->colors([
                        'success' => Order::DELIVERY_PICKUP,
                        'info' => Order::DELIVERY_DELIVERY,
                    ]),
                Tables\Columns\BadgeColumn::make('payment_method')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Order::PAYMENT_COD => 'COD',
                        Order::PAYMENT_GCASH => 'GCash',
                        Order::PAYMENT_BANK => 'Bank',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        Order::STATUS_PENDING => 'Pending',
                        Order::STATUS_CONFIRMED => 'Confirmed',
                        Order::STATUS_SHIPPED => 'Shipped',
                        Order::STATUS_DELIVERED => 'Delivered',
                        Order::STATUS_CANCELLED => 'Cancelled',
                    ]),
                Tables\Filters\SelectFilter::make('delivery_method')
                    ->options([
                        Order::DELIVERY_PICKUP => 'Pickup',
                        Order::DELIVERY_DELIVERY => 'Delivery',
                    ]),
                Tables\Filters\SelectFilter::make('payment_method')
                    ->options([
                        Order::PAYMENT_COD => 'Cash on Delivery',
                        Order::PAYMENT_GCASH => 'GCash',
                        Order::PAYMENT_BANK => 'Bank Transfer',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('confirm')
                    ->label('Confirm')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->action(function (Order $record) {
                        $record->update(['status' => Order::STATUS_CONFIRMED]);
                        
                        Notification::make()
                            ->title('Order Confirmed')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Order $record) => $record->status === Order::STATUS_PENDING),
                Tables\Actions\Action::make('ship')
                    ->label('Ship')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->action(function (Order $record) {
                        $record->update(['status' => Order::STATUS_SHIPPED]);
                        
                        Notification::make()
                            ->title('Order Shipped')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Order $record) => $record->status === Order::STATUS_CONFIRMED),
                Tables\Actions\Action::make('deliver')
                    ->label('Deliver')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->action(function (Order $record) {
                        $record->update(['status' => Order::STATUS_DELIVERED]);
                        
                        Notification::make()
                            ->title('Order Delivered')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Order $record) => $record->status === Order::STATUS_SHIPPED),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Order Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('order_number'),
                        Infolists\Components\TextEntry::make('user.name')
                            ->label('Customer'),
                        Infolists\Components\TextEntry::make('vendor.business_name')
                            ->label('Vendor'),
                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                Order::STATUS_PENDING => 'warning',
                                Order::STATUS_CONFIRMED => 'info',
                                Order::STATUS_SHIPPED => 'primary',
                                Order::STATUS_DELIVERED => 'success',
                                Order::STATUS_CANCELLED => 'danger',
                            }),
                    ])->columns(2),

                Infolists\Components\Section::make('Delivery Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('delivery_method')
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                Order::DELIVERY_PICKUP => 'Pickup',
                                Order::DELIVERY_DELIVERY => 'Delivery',
                            })
                            ->badge(),
                        Infolists\Components\TextEntry::make('delivery_address'),
                        Infolists\Components\TextEntry::make('delivery_fee')
                            ->money('PHP'),
                    ])->columns(2),

                Infolists\Components\Section::make('Payment Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('payment_method')
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                Order::PAYMENT_COD => 'Cash on Delivery',
                                Order::PAYMENT_GCASH => 'GCash',
                                Order::PAYMENT_BANK => 'Bank Transfer',
                            })
                            ->badge(),
                        Infolists\Components\TextEntry::make('total_amount')
                            ->money('PHP'),
                        Infolists\Components\ImageEntry::make('payment_proof')
                            ->label('Payment Proof'),
                    ])->columns(2),

                Infolists\Components\Section::make('Additional Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('notes'),
                        Infolists\Components\TextEntry::make('cancelled_reason')
                            ->visible(fn (Order $record) => $record->status === Order::STATUS_CANCELLED),
                        Infolists\Components\TextEntry::make('cancelled_at')
                            ->dateTime()
                            ->visible(fn (Order $record) => $record->status === Order::STATUS_CANCELLED),
                    ])->columns(2),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
