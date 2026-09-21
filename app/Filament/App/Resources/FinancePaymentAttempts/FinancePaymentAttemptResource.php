<?php

namespace App\Filament\App\Resources\FinancePaymentAttempts;

use App\Actions\Finance\SettleFinancePayment;
use App\Filament\App\Resources\TenantResource;
use App\Models\FinanceBill;
use App\Models\FinancePaymentAttempt;
use App\Models\User;
use App\Support\StudentValueLabel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends TenantResource<FinancePaymentAttempt>
 */
class FinancePaymentAttemptResource extends TenantResource
{
    protected static ?string $model = FinancePaymentAttempt::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Riwayat & Verifikasi Pembayaran';

    protected static ?string $modelLabel = 'Pembayaran';

    protected static ?string $pluralModelLabel = 'Riwayat & Verifikasi Pembayaran';

    protected static string $viewPermission = 'finance_payment.view';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('financeBill.student.name')->label('Siswa'),
            TextEntry::make('financeBill.title')->label('Tagihan'),
            TextEntry::make('financeBill.invoice_number')->label('Nomor invoice'),
            TextEntry::make('amount')
                ->label('Nominal')
                ->formatStateUsing(fn (mixed $state): string => 'Rp' . number_format((float) $state, 0, ',', '.')),
            TextEntry::make('paymentMethod.name')->label('Metode pembayaran')->badge(),
            TextEntry::make('status')
                ->label('Status')
                ->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::status($state))
                ->badge(),
            TextEntry::make('external_reference')->label('Referensi eksternal')->placeholder('-'),
            TextEntry::make('created_at')
                ->label('Diajukan pada')
                ->dateTime()
                ->timezone(fn (): string => static::tenantTimezone()),
            TextEntry::make('payment.settled_at')
                ->label('Diselesaikan pada')
                ->dateTime()
                ->timezone(fn (): string => static::tenantTimezone())
                ->placeholder('-'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('financeBill.student.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('financeBill.title')
                    ->label('Tagihan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('financeBill.invoice_number')->label('Nomor invoice')->searchable()->sortable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn (mixed $state): string => 'Rp' . number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('paymentMethod.name')->label('Metode pembayaran')->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::status($state))
                    ->badge()
                    ->color(fn (?string $state): string => static::statusColor($state)),
                TextColumn::make('external_reference')
                    ->label('Referensi eksternal')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Diajukan pada')
                    ->dateTime('d M Y, H:i')
                    ->timezone(fn (): string => static::tenantTimezone())
                    ->sortable(),
                TextColumn::make('id')
                    ->label('ID pembayaran')
                    ->searchable()
                    ->hidden(),
                TextColumn::make('payment.settled_at')
                    ->label('Diselesaikan pada')
                    ->dateTime('d M Y, H:i')
                    ->timezone(fn (): string => static::tenantTimezone())
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Menunggu',
                        'paid' => 'Lunas',
                        'failed' => 'Gagal',
                        'expired' => 'Kedaluwarsa',
                        'cancelled' => 'Dibatalkan',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->tooltip('Lihat detail pembayaran'),
                Action::make('approve')
                    ->label('Setujui')
                    ->color('success')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->iconButton()
                    ->tooltip('Setujui pembayaran')
                    ->requiresConfirmation()
                    ->visible(fn (FinancePaymentAttempt $record): bool => $record->status === 'pending' && self::canSettle())
                    ->action(function (FinancePaymentAttempt $record): void {
                        $user = auth()->user();

                        abort_unless($user instanceof User, 403);

                        app(SettleFinancePayment::class)($user, (string) $record->id);

                        Notification::make()
                            ->success()
                            ->title('Pembayaran disetujui')
                            ->body('Pembayaran berhasil dicatat dan tagihan diperbarui.')
                            ->send();
                    }),
                Action::make('receipt')
                    ->label('Kwitansi')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->iconButton()
                    ->tooltip('Lihat kwitansi')
                    ->url(fn (FinancePaymentAttempt $record): string => route('finance-bills.receipt', ['bill' => $record->financeBill]))
                    ->openUrlInNewTab()
                    ->visible(function (FinancePaymentAttempt $record): bool {
                        $bill = $record->financeBill;

                        return $record->status === 'paid'
                            && $bill instanceof FinanceBill
                            && $bill->status === 'paid'
                            && static::canView($record);
                    }),
                Action::make('downloadReceipt')
                    ->label('Unduh PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->iconButton()
                    ->tooltip('Unduh kwitansi PDF')
                    ->url(fn (FinancePaymentAttempt $record): string => route('finance-bills.receipt.pdf', ['bill' => $record->financeBill]))
                    ->openUrlInNewTab()
                    ->visible(function (FinancePaymentAttempt $record): bool {
                        $bill = $record->financeBill;

                        return $record->status === 'paid'
                            && $bill instanceof FinanceBill
                            && $bill->status === 'paid'
                            && static::canView($record);
                    }),
            ])
            ->poll('10s');
    }

    /** @return Builder<FinancePaymentAttempt> */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['financeBill.student', 'paymentMethod', 'payment'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('created_at');
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'paid' => 'success',
            'pending' => 'warning',
            'failed', 'cancelled' => 'danger',
            'expired' => 'gray',
            default => 'gray',
        };
    }

    public static function getNavigationBadge(): ?string
    {
        $pendingCount = static::getEloquentQuery()->where('status', 'pending')->count();

        return $pendingCount > 0 ? (string) $pendingCount : null;
    }

    public static function getNavigationBadgeColor(): string | array | null
    {
        return 'warning';
    }

    private static function canSettle(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('finance_payment.record'));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageFinancePaymentAttempts::route('/'),
        ];
    }
}
