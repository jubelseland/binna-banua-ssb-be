<?php

namespace App\Filament\App\Resources\BillTypes;

use App\Filament\App\Resources\TenantResource;
use App\Models\BillType;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class BillTypeResource extends TenantResource
{
    protected static ?string $model = BillType::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Jenis Tagihan';

    protected static ?string $modelLabel = 'Jenis Tagihan';

    protected static ?string $pluralModelLabel = 'Jenis Tagihan';

    protected static string $viewPermission = 'bill_type.view';

    protected static ?string $createPermission = 'bill_type.manage';

    protected static ?string $updatePermission = 'bill_type.manage';

    protected static array $formFields = ['name' => 'text', 'code' => 'text', 'default_amount' => 'number', 'billing_cycle' => 'text', 'description' => 'textarea', 'is_active' => 'boolean'];

    protected static array $tableFields = ['code' => 'text', 'name' => 'text', 'default_amount' => 'text', 'billing_cycle' => 'badge', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageBillTypes::route('/'),
        ];
    }
}
