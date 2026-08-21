<?php

namespace App\Filament\App\Resources\Students\Schemas;

use App\Enums\UserRole;
use App\Models\Student;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(150),
                Select::make('batch_id')
                    ->label('Kelompok')
                    ->relationship('batch', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('birthdate')
                    ->label('Tanggal lahir')
                    ->required(),
                Select::make('gender')
                    ->label('Jenis kelamin')
                    ->options([
                        'L' => 'Laki-laki',
                        'P' => 'Perempuan',
                    ])
                    ->required(),
                Textarea::make('address')
                    ->label('Alamat')
                    ->rows(3)
                    ->columnSpanFull(),
                TextInput::make('photo_url')
                    ->label('URL foto')
                    ->url()
                    ->maxLength(255),
                DatePicker::make('join_date')
                    ->label('Tanggal bergabung')
                    ->required(),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Aktif',
                        'inactive' => 'Tidak aktif',
                        'alumni' => 'Alumni',
                    ])
                    ->default('active')
                    ->required(),
                Select::make('user_id')
                    ->label('Akun siswa')
                    ->relationship(
                        'user',
                        'name',
                        fn (Builder $query, ?Student $record): Builder => $query
                            ->where('tenant_id', auth()->user()?->tenant_id)
                            ->where('role', UserRole::Siswa->value)
                            ->where(function (Builder $query) use ($record): void {
                                $query->whereDoesntHave('student');

                                if ($record?->user_id !== null) {
                                    $query->orWhereHas('student', fn (Builder $studentQuery): Builder => $studentQuery
                                        ->whereKey($record->getKey()));
                                }
                            }),
                    )
                    ->searchable()
                    ->preload()
                    ->nullable(),
            ]);
    }
}
