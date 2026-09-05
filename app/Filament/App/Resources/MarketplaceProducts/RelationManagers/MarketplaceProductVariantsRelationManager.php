<?php

namespace App\Filament\App\Resources\MarketplaceProducts\RelationManagers;

use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariant;
use App\Models\User;
use App\Services\MarketplaceProductService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MarketplaceProductVariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Varian produk';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $ownerRecord instanceof MarketplaceProduct
            && $user instanceof User
            && (string) $ownerRecord->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission('marketplace.product.view'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->formComponents());
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('color')->label('Warna')->searchable(),
                TextColumn::make('size')->label('Ukuran')->searchable(),
                TextColumn::make('price')->label('Harga')->money('IDR'),
                TextColumn::make('stock_quantity')->label('Stok')->numeric(),
                TextColumn::make('is_active')->label('Aktif')->badge(),
            ])
            ->headerActions([
                Action::make('createVariant')
                    ->label('Tambah varian')
                    ->schema($this->formComponents())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (array $data): void {
                        $user = auth()->user();
                        $product = $this->getOwnerRecord();
                        abort_unless($user instanceof User && $product instanceof MarketplaceProduct, 403);
                        abort_unless(static::canManage() && (string) $product->tenant_id === (string) $user->tenant_id, 403);

                        $product->variants()->create([...$data, 'tenant_id' => $user->tenant_id]);
                        Notification::make()->success()->title('Varian produk ditambahkan')->send();
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit varian')
                    ->visible(fn (): bool => static::canManage()),
                Action::make('updateStock')
                    ->label('Atur stok')
                    ->icon(Heroicon::OutlinedCube)
                    ->iconButton()
                    ->tooltip('Atur stok varian')
                    ->schema([
                        TextInput::make('stock_quantity')->label('Jumlah stok')->numeric()->integer()->minValue(0)->required(),
                    ])
                    ->fillForm(fn (MarketplaceProductVariant $record): array => ['stock_quantity' => $record->stock_quantity])
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (MarketplaceProductVariant $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        app(MarketplaceProductService::class)->updateVariantStock($user, $record, (int) $data['stock_quantity']);
                        Notification::make()->success()->title('Stok varian diperbarui')->send();
                    }),
                Action::make('addStock')
                    ->label('Tambah stok')
                    ->icon(Heroicon::OutlinedPlus)
                    ->iconButton()
                    ->tooltip('Tambah stok varian')
                    ->schema([
                        TextInput::make('quantity')->label('Jumlah tambahan')->numeric()->integer()->minValue(1)->required(),
                    ])
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (MarketplaceProductVariant $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        app(MarketplaceProductService::class)->addVariantStock($user, $record, (int) $data['quantity']);
                        Notification::make()->success()->title('Stok varian ditambahkan')->send();
                    }),
            ]);
    }

    /** @return array<int, Component> */
    private function formComponents(): array
    {
        return [
            TextInput::make('color')->label('Warna')->required()->maxLength(80),
            TextInput::make('size')->label('Ukuran')->required()->maxLength(40),
            TextInput::make('price')->label('Harga')->numeric()->minValue(0)->required(),
            TextInput::make('stock_quantity')->label('Stok awal')->numeric()->integer()->minValue(0)->required()->default(0),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ];
    }

    private static function canManage(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('marketplace.product.manage'));
    }
}
