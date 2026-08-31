<?php

namespace App\Filament\App\Pages;

use App\Models\Tenant;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class TenantProfile extends EditTenantProfile
{
    public static function getLabel(): string
    {
        return 'Profil SSB & Pengaturan';
    }

    public function form(Schema $schema): Schema
    {
        return $this->defaultForm($schema)
            ->components([
                Section::make('Profil SSB')
                    ->schema([
                        TextInput::make('name')->label('Nama SSB')->required()->disabled(fn (): bool => ! $this->canUpdateProfile()),
                        TextInput::make('slug')->label('Slug')->required()->disabled(fn (): bool => ! $this->canUpdateProfile()),
                        TextInput::make('email')->label('Email')->email()->nullable()->disabled(fn (): bool => ! $this->canUpdateProfile()),
                        TextInput::make('phone')->label('Telepon')->nullable()->disabled(fn (): bool => ! $this->canUpdateProfile()),
                        TextInput::make('address')->label('Alamat')->nullable()->disabled(fn (): bool => ! $this->canUpdateProfile()),
                    ])
                    ->columns(2),
                Section::make('Pengaturan')
                    ->schema([
                        TextInput::make('timezone')->label('Timezone')->required()->disabled(fn (): bool => ! $this->canUpdateSettings()),
                    ]),
                Section::make('Pengaturan Absensi')
                    ->schema([
                        TextInput::make('attendance_latitude')->label('Latitude')->numeric()->required()->disabled(fn (): bool => ! $this->canUpdateAttendance()),
                        TextInput::make('attendance_longitude')->label('Longitude')->numeric()->required()->disabled(fn (): bool => ! $this->canUpdateAttendance()),
                        TextInput::make('attendance_radius_meters')->label('Radius (meter)')->numeric()->integer()->minValue(1)->required()->disabled(fn (): bool => ! $this->canUpdateAttendance()),
                        Toggle::make('attendance_require_selfie')->label('Wajib selfie')->disabled(fn (): bool => ! $this->canUpdateAttendance()),
                        Toggle::make('attendance_is_active')->label('Absensi aktif')->disabled(fn (): bool => ! $this->canUpdateAttendance()),
                    ])
                    ->columns(2),
            ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $settings = $this->tenant->settings;
        $attendance = $this->tenant->attendanceSettings;

        return $data + [
            'timezone' => $settings?->timezone,
            'attendance_latitude' => $attendance?->latitude,
            'attendance_longitude' => $attendance?->longitude,
            'attendance_radius_meters' => $attendance?->radius_meters,
            'attendance_require_selfie' => $attendance?->require_selfie,
            'attendance_is_active' => $attendance?->is_active,
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Tenant $tenant */
        $tenant = $record;
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        if ($this->canUpdateProfile()) {
            $tenant->update(array_intersect_key($data, array_flip(['name', 'slug', 'email', 'phone', 'address'])));
        }

        if ($this->canUpdateSettings()) {
            $tenant->settings()->updateOrCreate([], ['timezone' => $data['timezone']]);
        }

        if ($this->canUpdateAttendance()) {
            $tenant->attendanceSettings()->updateOrCreate([], [
                'latitude' => $data['attendance_latitude'],
                'longitude' => $data['attendance_longitude'],
                'radius_meters' => $data['attendance_radius_meters'],
                'require_selfie' => (bool) ($data['attendance_require_selfie'] ?? true),
                'is_active' => (bool) ($data['attendance_is_active'] ?? true),
            ]);
        }

        return $tenant->refresh();
    }

    public static function canView(Model $tenant): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && (string) $user->tenant_id === (string) $tenant->getKey()
            && ($user->hasRole('admin')
                || $user->hasPermission('tenant.profile.view')
                || $user->hasPermission('tenant.profile.update')
                || $user->hasPermission('tenant.settings.view')
                || $user->hasPermission('tenant.settings.update')
                || $user->hasPermission('tenant.attendance_settings.view')
                || $user->hasPermission('tenant.attendance_settings.update'));
    }

    private function canUpdateProfile(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('tenant.profile.update'));
    }

    private function canUpdateSettings(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('tenant.settings.update'));
    }

    private function canUpdateAttendance(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('tenant.attendance_settings.update'));
    }
}
