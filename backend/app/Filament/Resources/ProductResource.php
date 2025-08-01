<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Product Management';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Product Information')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Owner')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('vendor_id')
                            ->label('Vendor')
                            ->relationship('vendor', 'business_name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->required()
                            ->rows(4),
                        Forms\Components\Select::make('category')
                            ->options(Product::CATEGORIES)
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Pricing & Inventory')
                    ->schema([
                        Forms\Components\TextInput::make('price')
                            ->numeric()
                            ->prefix('₱')
                            ->required(),
                        Forms\Components\TextInput::make('stock_quantity')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('weight')
                            ->numeric()
                            ->suffix('kg'),
                        Forms\Components\TextInput::make('dimensions')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('materials')
                            ->maxLength(255),
                    ])->columns(3),

                Forms\Components\Section::make('Images')
                    ->schema([
                        Forms\Components\FileUpload::make('images')
                            ->multiple()
                            ->image()
                            ->directory('products')
                            ->visibility('public')
                            ->maxFiles(5),
                    ]),

                Forms\Components\Section::make('Status & Features')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->options([
                                Product::STATUS_PENDING => 'Pending',
                                Product::STATUS_APPROVED => 'Approved',
                                Product::STATUS_REJECTED => 'Rejected',
                            ])
                            ->required(),
                        Forms\Components\Toggle::make('is_featured')
                            ->label('Featured Product'),
                        Forms\Components\Toggle::make('is_pinned')
                            ->label('Pinned Product'),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('images')
                    ->label('Image')
                    ->getStateUsing(fn (Product $record) => $record->images[0] ?? null)
                    ->defaultImageUrl('/placeholder.svg?height=60&width=60'),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Owner')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('vendor.business_name')
                    ->label('Vendor')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('category')
                    ->formatStateUsing(fn (string $state): string => Product::CATEGORIES[$state] ?? $state),
                Tables\Columns\TextColumn::make('price')
                    ->money('PHP')
                    ->sortable(),
                Tables\Columns\TextColumn::make('stock_quantity')
                    ->label('Stock')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => Product::STATUS_PENDING,
                        'success' => Product::STATUS_APPROVED,
                        'danger' => Product::STATUS_REJECTED,
                    ]),
                Tables\Columns\IconColumn::make('is_featured')
                    ->boolean()
                    ->label('Featured'),
                Tables\Columns\IconColumn::make('is_pinned')
                    ->boolean()
                    ->label('Pinned'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        Product::STATUS_PENDING => 'Pending',
                        Product::STATUS_APPROVED => 'Approved',
                        Product::STATUS_REJECTED => 'Rejected',
                    ]),
                Tables\Filters\SelectFilter::make('category')
                    ->options(Product::CATEGORIES),
                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('Featured'),
                Tables\Filters\TernaryFilter::make('is_pinned')
                    ->label('Pinned'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->action(function (Product $record) {
                        $record->update(['status' => Product::STATUS_APPROVED]);
                        
                        Notification::make()
                            ->title('Product Approved')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Product $record) => $record->status === Product::STATUS_PENDING)
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->action(function (Product $record) {
                        $record->update(['status' => Product::STATUS_REJECTED]);
                        
                        Notification::make()
                            ->title('Product Rejected')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Product $record) => $record->status === Product::STATUS_PENDING)
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('toggle_featured')
                    ->label(fn (Product $record) => $record->is_featured ? 'Remove Featured' : 'Make Featured')
                    ->icon('heroicon-o-star')
                    ->color('warning')
                    ->action(fn (Product $record) => $record->update(['is_featured' => !$record->is_featured])),
                Tables\Actions\Action::make('toggle_pinned')
                    ->label(fn (Product $record) => $record->is_pinned ? 'Unpin' : 'Pin')
                    ->icon('heroicon-o-bookmark')
                    ->color('info')
                    ->action(fn (Product $record) => $record->update(['is_pinned' => !$record->is_pinned])),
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
                Infolists\Components\Section::make('Product Information')
                    ->schema([
                        Infolists\Components\ImageEntry::make('images')
                            ->label('Images')
                            ->getStateUsing(fn (Product $record) => $record->images ?? []),
                        Infolists\Components\TextEntry::make('name'),
                        Infolists\Components\TextEntry::make('description'),
                        Infolists\Components\TextEntry::make('category')
                            ->formatStateUsing(fn (string $state): string => Product::CATEGORIES[$state] ?? $state)
                            ->badge(),
                        Infolists\Components\TextEntry::make('user.name')
                            ->label('Owner'),
                        Infolists\Components\TextEntry::make('vendor.business_name')
                            ->label('Vendor'),
                    ])->columns(2),

                Infolists\Components\Section::make('Pricing & Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('price')
                            ->money('PHP'),
                        Infolists\Components\TextEntry::make('stock_quantity')
                            ->label('Stock'),
                        Infolists\Components\TextEntry::make('weight')
                            ->suffix(' kg'),
                        Infolists\Components\TextEntry::make('dimensions'),
                        Infolists\Components\TextEntry::make('materials'),
                    ])->columns(3),

                Infolists\Components\Section::make('Status & Features')
                    ->schema([
                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                Product::STATUS_PENDING => 'warning',
                                Product::STATUS_APPROVED => 'success',
                                Product::STATUS_REJECTED => 'danger',
                            }),
                        Infolists\Components\IconEntry::make('is_featured')
                            ->boolean()
                            ->label('Featured'),
                        Infolists\Components\IconEntry::make('is_pinned')
                            ->boolean()
                            ->label('Pinned'),
                    ])->columns(3),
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
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'view' => Pages\ViewProduct::route('/{record}'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
