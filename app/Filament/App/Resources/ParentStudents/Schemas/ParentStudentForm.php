<?php

namespace App\Filament\App\Resources\ParentStudents\Schemas;

use App\Enums\UserRole;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ParentStudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->label('Siswa')
                    ->relationship(
                        'student',
                        'name',
                        fn (Builder $query): Builder => $query
                            ->where('students.tenant_id', auth()->user()?->tenant_id)
                            ->whereNull('students.deleted_at'),
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('user_id')
                    ->label('Orang tua / wali')
                    ->relationship(
                        'user',
                        'name',
                        fn (Builder $query): Builder => $query
                            ->where('tenant_id', auth()->user()?->tenant_id)
                            ->where('role', UserRole::OrangTua->value),
                    )
                    ->getOptionLabelFromRecordUsing(fn ($record): string => $record->name . ' (' . $record->email . ')')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('relation')
                    ->label('Relasi')
                    ->options([
                        'ayah' => 'Ayah',
                        'ibu' => 'Ibu',
                        'wali' => 'Wali',
                    ])
                    ->required(),
                Toggle::make('is_primary_contact')
                    ->label('Kontak utama')
                    ->helperText('Kontak utama menerima notifikasi dan kredensial awal akun siswa.')
                    ->default(true),
            ]);
    }
}
