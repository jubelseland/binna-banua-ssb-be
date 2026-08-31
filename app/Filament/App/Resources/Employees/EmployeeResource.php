<?php

namespace App\Filament\App\Resources\Employees;

use App\Filament\App\Resources\TenantResource;
use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeResource extends TenantResource
{
    protected static ?string $model = Employee::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Personel';

    protected static ?string $navigationLabel = 'Employee';

    protected static ?string $modelLabel = 'Employee';

    protected static ?string $pluralModelLabel = 'Employee';

    protected static string $viewPermission = 'employee.view';

    protected static ?string $createPermission = 'employee.create';

    protected static ?string $updatePermission = 'employee.update';

    protected static array $formFields = ['user_id' => ['type' => 'relation', 'model' => 'App\Models\User', 'display' => 'name'], 'employee_number' => 'text', 'full_name' => 'text', 'employee_type' => 'text', 'phone' => 'text', 'address' => 'textarea', 'birth_date' => 'date', 'join_date' => 'date', 'employment_status' => 'text'];

    protected static array $tableFields = ['employee_number' => 'text', 'full_name' => 'text', 'employee_type' => 'text', 'employment_status' => 'badge', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::employeeFormComponents());
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('employee_number')->label('Nomor')->searchable()->sortable(),
            TextColumn::make('full_name')->label('Nama')->searchable()->sortable(),
            TextColumn::make('employee_type')->label('Tipe')->badge(),
            TextColumn::make('employment_status')->label('Status')->badge(),
            IconColumn::make('is_active')->label('Aktif')->boolean(),
        ])->recordActions([
            Action::make('editEmployee')
                ->label('Edit')
                ->schema(static::employeeFormComponents())
                ->fillForm(fn (Employee $record): array => $record->only(['user_id', 'employee_number', 'full_name', 'employee_type', 'phone', 'address', 'birth_date', 'join_date', 'employment_status']))
                ->visible(fn (Employee $record): bool => static::canEdit($record))
                ->action(function (Employee $record, array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && static::canEdit($record), 403);
                    app(EmployeeService::class)->update($user, (string) $record->id, $data);
                    Notification::make()->success()->title('Employee diperbarui')->send();
                }),
            Action::make('activate')
                ->label('Aktifkan')
                ->color('success')
                ->visible(fn (Employee $record): bool => ! $record->is_active && static::canStatus($record, 'employee.activate'))
                ->action(function (Employee $record): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && static::canStatus($record, 'employee.activate'), 403);
                    app(EmployeeService::class)->setActive($user, (string) $record->id, true);
                    Notification::make()->success()->title('Employee diaktifkan')->send();
                }),
            Action::make('deactivate')
                ->label('Nonaktifkan')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (Employee $record): bool => $record->is_active && static::canStatus($record, 'employee.deactivate'))
                ->action(function (Employee $record): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && static::canStatus($record, 'employee.deactivate'), 403);
                    app(EmployeeService::class)->setActive($user, (string) $record->id, false);
                    Notification::make()->success()->title('Employee dinonaktifkan')->send();
                }),
        ]);
    }

    /** @return array<int, Component> */
    public static function employeeFormComponents(): array
    {
        return [
            Select::make('user_id')
                ->label('Akun User')
                ->options(fn (): array => User::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->nullable(),
            TextInput::make('employee_number')->label('Nomor Employee')->maxLength(50),
            TextInput::make('full_name')->label('Nama lengkap')->required()->maxLength(150),
            TextInput::make('employee_type')->label('Tipe Employee')->maxLength(50),
            TextInput::make('phone')->label('Telepon')->maxLength(30),
            Textarea::make('address')->label('Alamat')->rows(3),
            DatePicker::make('birth_date')->label('Tanggal lahir')->nullable(),
            DatePicker::make('join_date')->label('Tanggal bergabung')->nullable(),
            TextInput::make('employment_status')->label('Status kepegawaian')->maxLength(30),
        ];
    }

    private static function canStatus(Employee $record, string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && (string) $record->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission($permission));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageEmployees::route('/'),
        ];
    }
}
