<?php

namespace App\Filament\App\Resources\Coaches\Schemas;

use App\Enums\UserRole;
use App\Models\Coach;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class CoachForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Akun pelatih')
                    ->relationship(
                        'user',
                        'name',
                        fn (Builder $query, ?Coach $record): Builder => $query
                            ->where('tenant_id', auth()->user()?->tenant_id)
                            ->where('role', UserRole::Pelatih->value)
                            ->where(function (Builder $query) use ($record): void {
                                $query->whereDoesntHave('coach');

                                if ($record?->user_id !== null) {
                                    $query->orWhereHas('coach', fn (Builder $coachQuery): Builder => $coachQuery
                                        ->whereKey($record->getKey()));
                                }
                            }),
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(150),
                TextInput::make('specialization')
                    ->label('Spesialisasi')
                    ->placeholder('Contoh: Teknik dasar, kiper, fisik')
                    ->maxLength(100),
                TextInput::make('phone')
                    ->label('Nomor telepon')
                    ->tel()
                    ->maxLength(20),
                DatePicker::make('join_date')
                    ->label('Tanggal bergabung')
                    ->nullable(),
            ]);
    }
}
