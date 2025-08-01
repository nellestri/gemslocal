<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VendorResource\Pages;
use App\Models\Vendor;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;

class VendorResource extends Resource
{
    protected static ?string $model = Vendor::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Vendor Management';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Business Information')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('User')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('business_name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('business_type')
                            ->options(Vendor::BUSINESS_TYPES)
                            ->required(),
                        Forms\Components\Textarea::make('business_description')
                            ->required()
                            ->rows(3),
                        Forms\Components\TextInput::make('business_address')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('business_phone')
                            ->tel()
                            ->required()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('business_email')
                            ->email()
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),

                Forms\Components\Section::make('Operating Hours')
                    ->schema([
                        Forms\Components\TimePicker::make('opening_hours')
                            ->label('Opening Time'),
                        Forms\Components\TimePicker::make('closing_hours')
                            ->label('Closing Time'),
                    ])->columns(2),

                Forms\Components\Section::make('Documents')
                    ->schema([
                        Forms\Components\FileUpload::make('business_permit')
                            ->label('Business Permit')
                            ->directory('vendor-documents')
                            ->visibility('private'),
                        Forms\Components\FileUpload::make('valid_id')
                            ->label('Valid ID')
                            ->directory('vendor-documents')
                            ->visibility('private'),
                    ])->columns(2),

                Forms\Components\Section::make('Status & Settings')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->options([
                                Vendor::STATUS_PENDING => 'Pending',
                                Vendor::STATUS_APPROVED => 'Approved',
                                Vendor::STATUS_REJECTED => 'Rejected',
                            ])
                            ->required(),
                        Forms\Components\Toggle::make('is_featured')
                            ->label('Featured Vendor'),
                        Forms\Components\DateTimePicker::make('subscription_expires_at')
                            ->label('Subscription Expires'),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Owner')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('business_name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('business_type')
                    ->formatStateUsing(fn (string $state): string => Vendor::BUSINESS_TYPES[$state] ?? $state)
                    ->colors([
                        'primary' => 'coffee_shop',
                        'success' => 'bakeshop',
                        'warning' => 'resort',
                        'danger' => 'restaurant',
                        'info' => 'handicraft',
                    ]),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => Vendor::STATUS_PENDING,
                        'success' => Vendor::STATUS_APPROVED,
                        'danger' => Vendor::STATUS_REJECTED,
                    ]),
                Tables\Columns\IconColumn::make('is_featured')
                    ->boolean()
                    ->label('Featured'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('subscription_expires_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        Vendor::STATUS_PENDING => 'Pending',
                        Vendor::STATUS_APPROVED => 'Approved',
                        Vendor::STATUS_REJECTED => 'Rejected',
                    ]),
                Tables\Filters\SelectFilter::make('business_type')
                    ->options(Vendor::BUSINESS_TYPES),
                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('Featured'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->action(function (Vendor $record) {
                        $record->update(['status' => Vendor::STATUS_APPROVED]);
                        $record->user->update(['role' => User::ROLE_VENDOR]);
                        
                        Notification::make()
                            ->title('Vendor Approved')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Vendor $record) => $record->status === Vendor::STATUS_PENDING)
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->action(function (Vendor $record) {
                        $record->update(['status' => Vendor::STATUS_REJECTED]);
                        
                        Notification::make()
                            ->title('Vendor Rejected')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Vendor $record) => $record->status === Vendor::STATUS_PENDING)
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('toggle_featured')
                    ->label(fn (Vendor $record) => $record->is_featured ? 'Remove Featured' : 'Make Featured')
                    ->icon('heroicon-o-star')
                    ->color('warning')
                    ->action(fn (Vendor $record) => $record->update(['is_featured' => !$record->is_featured])),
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
                Infolists\Components\Section::make('Business Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('user.name')
                            ->label('Owner'),
                        Infolists\Components\TextEntry::make('business_name'),
                        Infolists\Components\TextEntry::make('business_type')
                            ->formatStateUsing(fn (string $state): string => Vendor::BUSINESS_TYPES[$state] ?? $state)
                            ->badge(),
                        Infolists\Components\TextEntry::make('business_description'),
                        Infolists\Components\TextEntry::make('business_address'),
                        Infolists\Components\TextEntry::make('business_phone'),
                        Infolists\Components\TextEntry::make('business_email'),
                    ])->columns(2),

                Infolists\Components\Section::make('Operating Hours')
                    ->schema([
                        Infolists\Components\TextEntry::make('opening_hours')
                            ->time(),
                        Infolists\Components\TextEntry::make('closing_hours')
                            ->time(),
                    ])->columns(2),

                Infolists\Components\Section::make('Documents')
                    ->schema([
                        Infolists\Components\ImageEntry::make('business_permit')
                            ->label('Business Permit'),
                        Infolists\Components\ImageEntry::make('valid_id')
                            ->label('Valid ID'),
                    ])->columns(2),

                Infolists\Components\Section::make('Status & Settings')
                    ->schema([
                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                Vendor::STATUS_PENDING => 'warning',
                                Vendor::STATUS_APPROVED => 'success',
                                Vendor::STATUS_REJECTED => 'danger',
                            }),
                        Infolists\Components\IconEntry::make('is_featured')
                            ->boolean()
                            ->label('Featured'),
                        Infolists\Components\TextEntry::make('subscription_expires_at')
                            ->dateTime(),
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
            'index' => Pages\ListVendors::route('/'),
            'create' => Pages\CreateVendor::route('/create'),
            'view' => Pages\ViewVendor::route('/{record}'),
            'edit' => Pages\EditVendor::route('/{record}/edit'),
        ];
    }
}
