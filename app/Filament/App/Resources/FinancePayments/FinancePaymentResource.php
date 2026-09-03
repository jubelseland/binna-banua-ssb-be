<?php

namespace App\Filament\App\Resources\FinancePayments;

use App\Filament\App\Resources\TenantResource;
use App\Models\FinancePayment;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FinancePaymentResource extends TenantResource
{
    protected static ?string $model = FinancePayment::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Riwayat Pembayaran';

    protected static ?string $modelLabel = 'Riwayat Pembayaran';

    protected static ?string $pluralModelLabel = 'Riwayat Pembayaran';

    protected static string $viewPermission = 'finance_payment.view';

    protected static array $formFields = ['finance_bill_id' => ['type' => 'relation', 'model' => 'FinanceBill', 'display' => 'title'], 'payment_attempt_id' => ['type' => 'relation', 'model' => 'FinancePaymentAttempt', 'display' => 'external_reference'], 'amount_paid' => 'number', 'fee_amount' => 'number', 'paid_at' => 'datetime', 'settled_at' => 'datetime'];

    protected static array $tableFields = ['financeBill.title' => 'text', 'amount_paid' => 'text', 'paid_at' => 'datetime', 'settled_at' => 'datetime'];

    protected static array $filters = [];

    public static function table(Table $table): Table
    {
        return parent::table($table)->columns([
            TextColumn::make('financeBill.title')
                ->label('Tagihan')
                ->searchable()
                ->sortable(),
            TextColumn::make('amount_paid')
                ->label('Jumlah dibayar')
                ->formatStateUsing(fn (mixed $state): string => 'Rp' . number_format((float) $state, 0, ',', '.'))
                ->sortable(),
            TextColumn::make('paid_at')
                ->label('Tanggal pembayaran')
                ->dateTime('d M Y, H:i')
                ->sortable(),
            TextColumn::make('settled_at')
                ->label('Tanggal penyelesaian')
                ->dateTime('d M Y, H:i')
                ->placeholder('-')
                ->sortable(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageFinancePayments::route('/'),
        ];
    }
}
