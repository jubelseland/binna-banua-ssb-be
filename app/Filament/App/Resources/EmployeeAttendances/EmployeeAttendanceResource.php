<?php

namespace App\Filament\App\Resources\EmployeeAttendances;

use App\Filament\App\Resources\TenantResource;
use App\Models\EmployeeAttendanceEntry;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class EmployeeAttendanceResource extends TenantResource
{
    protected static ?string $model = EmployeeAttendanceEntry::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Personel';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Absensi Pegawai dan Pelatih';

    protected static ?string $modelLabel = 'Absensi Pegawai dan Pelatih';

    protected static ?string $pluralModelLabel = 'Absensi Pegawai dan Pelatih';

    protected static string $viewPermission = 'employee_attendance.view';

    protected static ?string $updatePermission = 'employee_attendance.override';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('notes')->label('Catatan')->rows(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.full_name')->label('Pegawai')->searchable()->sortable(),
                TextColumn::make('attendance_date')->label('Tanggal')->date()->sortable(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('check_in_at')->label('Check-in')->dateTime(),
                TextColumn::make('check_out_at')->label('Check-out')->dateTime(),
                TextColumn::make('check_in_distance_meters')->label('Jarak masuk (m)'),
                TextColumn::make('check_in_selfie_path')->label('Selfie masuk')->placeholder('Tidak ada'),
            ])
            ->filters([
                Filter::make('attendance_date')
                    ->form([DatePicker::make('date')->label('Tanggal')])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['date'] ?? null),
                        fn (Builder $dateQuery): Builder => $dateQuery->whereDate('attendance_date', $data['date']),
                    )),
                static::employeeRoleFilter(),
            ])
            ->recordActions([
                Action::make('override')
                    ->label('Koreksi')
                    ->schema([Textarea::make('notes')->label('Catatan')->rows(3)])
                    ->fillForm(fn (EmployeeAttendanceEntry $record): array => $record->only(['notes']))
                    ->visible(fn (EmployeeAttendanceEntry $record): bool => static::canEdit($record))
                    ->action(function (EmployeeAttendanceEntry $record, array $data): void {
                        abort_unless(static::canEdit($record), 403);

                        $record->update($data);
                        Notification::make()->success()->title('Absensi pegawai dikoreksi')->send();
                    }),
            ]);
    }

    protected static function recordIsAccessible(Model $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->tenant_id !== null
            && static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageEmployeeAttendances::route('/'),
        ];
    }
}
