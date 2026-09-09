<?php

namespace App\Filament\App\Resources\MarketplaceOrders;

use App\Actions\Marketplace\CompleteMarketplaceOrder;
use App\Filament\App\Resources\TenantResource;
use App\Models\MarketplaceOrder;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MarketplaceOrderResource extends TenantResource
{
    protected static ?string $model = MarketplaceOrder::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Toko Merchandise';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Riwayat Pesanan';

    protected static ?string $modelLabel = 'Riwayat Pesanan';

    protected static ?string $pluralModelLabel = 'Riwayat Pesanan';

    protected static string $viewPermission = 'marketplace.order.view';

    protected static array $formFields = ['order_number' => 'text', 'buyer_user_id' => ['type' => 'relation', 'model' => 'App\Models\User', 'display' => 'email'], 'status' => 'badge', 'payment_method' => 'badge', 'sale_note' => 'textarea', 'completed_at' => 'datetime'];

    protected static array $tableFields = ['order_number' => 'text', 'buyer.email' => 'text', 'status' => 'badge', 'payment_method' => 'badge', 'completed_at' => 'datetime'];

    protected static array $filters = ['status' => ['pending' => 'Menunggu', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'], 'payment_method' => ['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS']];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('payment_method')
                ->label('Metode pembayaran')
                ->options(['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'])
                ->required(),
            Textarea::make('sale_note')->label('Catatan penjualan')->rows(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->columns([
                TextColumn::make('order_number')
                    ->label('Nomor pesanan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('buyer.email')
                    ->label('Pembeli')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('order_items_count')
                    ->label('Item')
                    ->counts('orderItems')
                    ->numeric(),
                TextColumn::make('status')
                    ->label('Status pesanan')
                    ->formatStateUsing(fn (string $state): string => static::statusLabels()[$state] ?? $state)
                    ->badge(),
                TextColumn::make('payment_method')
                    ->label('Metode pembayaran')
                    ->formatStateUsing(fn (?string $state): string => static::paymentMethodLabels()[$state] ?? '-')
                    ->badge(),
                TextColumn::make('completed_at')
                    ->label('Tanggal selesai')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->tooltip('Lihat detail pesanan'),
                Action::make('complete')
                    ->label('Selesaikan')
                    ->color('success')
                    ->requiresConfirmation()
                    ->schema([
                        Select::make('payment_method')
                            ->label('Metode pembayaran')
                            ->options(['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'])
                            ->required(),
                        Textarea::make('sale_note')->label('Catatan penjualan')->rows(3),
                    ])
                    ->visible(fn (Model $record): bool => $record instanceof MarketplaceOrder
                        && $record->status === 'pending'
                        && ($user = auth()->user()) instanceof User
                        && ($user->hasRole('admin') || $user->hasPermission('marketplace.order.complete')))
                    ->action(function (MarketplaceOrder $record, array $data): void {
                        $user = auth()->user();

                        if (! $user instanceof User) {
                            abort(403);
                        }

                        app(CompleteMarketplaceOrder::class)($user, $record->getKey(), $data);
                    }),
            ]);
    }

    /** @return array<string, string> */
    public static function statusLabels(): array
    {
        return [
            'pending' => 'Menunggu',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }

    /** @return array<string, string> */
    public static function paymentMethodLabels(): array
    {
        return [
            'cash' => 'Tunai',
            'transfer' => 'Transfer',
            'qris' => 'QRIS',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMarketplaceOrders::route('/'),
            'view' => Pages\ViewMarketplaceOrder::route('/{record}'),
        ];
    }

    public static function getRelations(): array
    {
        return [RelationManagers\MarketplaceOrderItemsRelationManager::class];
    }

    /** @return Builder<MarketplaceOrder> */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['buyer'])->withCount('orderItems');
    }
}
