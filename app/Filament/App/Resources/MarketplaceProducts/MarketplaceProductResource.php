<?php

namespace App\Filament\App\Resources\MarketplaceProducts;

use App\Filament\App\Resources\TenantResource;
use App\Models\MarketplaceProduct;
use App\Models\User;
use App\Services\MarketplaceProductService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MarketplaceProductResource extends TenantResource
{
    protected static ?string $model = MarketplaceProduct::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Marketplace';

    protected static ?string $navigationLabel = 'Produk Marketplace';

    protected static ?string $modelLabel = 'Produk Marketplace';

    protected static ?string $pluralModelLabel = 'Produk Marketplace';

    protected static string $viewPermission = 'marketplace.product.view';

    protected static ?string $createPermission = 'marketplace.product.manage';

    protected static ?string $updatePermission = 'marketplace.product.manage';

    protected static array $formFields = [
        'marketplace_category_id' => ['type' => 'relation', 'model' => 'App\Models\MarketplaceCategory', 'display' => 'name_indonesian'],
        'name_indonesian' => 'text',
        'name_english' => 'text',
        'description_indonesian' => 'textarea',
        'description_english' => 'textarea',
        'image_path' => ['type' => 'image', 'label' => 'Gambar produk', 'directory' => 'marketplace-products'],
        'price' => 'number',
        'is_active' => 'boolean',
    ];

    protected static array $tableFields = ['name_indonesian' => 'text', 'category.name_indonesian' => 'text', 'price' => 'text', 'stock_quantity' => 'text', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function table(Table $table): Table
    {
        return parent::table($table)->recordActions([
            Action::make('updateStock')
                ->label('Ubah stok')
                ->schema([TextInput::make('stock_quantity')->label('Jumlah stok')->numeric()->integer()->minValue(0)->required()])
                ->fillForm(fn (MarketplaceProduct $record): array => ['stock_quantity' => $record->stock_quantity])
                ->visible(fn (MarketplaceProduct $record): bool => static::canManageStock($record))
                ->action(function (MarketplaceProduct $record, array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    abort_unless(static::canManageStock($record), 403);
                    app(MarketplaceProductService::class)->updateStock($user, $record, (int) $data['stock_quantity']);
                    Notification::make()->success()->title('Stok produk diperbarui')->send();
                }),
        ]);
    }

    private static function canManageStock(Model $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && (string) $record->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission('marketplace.product.stock_update'));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMarketplaceProducts::route('/'),
        ];
    }
}
