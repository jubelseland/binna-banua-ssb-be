<?php

namespace App\Filament\App\Resources\Schedules\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('batch_id')
                    ->label('Kelompok')
                    ->relationship(
                        'batch',
                        'name',
                        fn (Builder $query): Builder => $query
                            ->where('tenant_id', auth()->user()?->tenant_id),
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('coach_id')
                    ->label('Pelatih pengampu')
                    ->relationship(
                        'coach',
                        'name',
                        fn (Builder $query): Builder => $query
                            ->where('tenant_id', auth()->user()?->tenant_id),
                    )
                    ->searchable()
                    ->preload()
                    ->nullable(),
                DatePicker::make('session_date')
                    ->label('Tanggal latihan')
                    ->required(),
                TimePicker::make('start_time')
                    ->label('Mulai')
                    ->seconds(false)
                    ->required(),
                TimePicker::make('end_time')
                    ->label('Selesai')
                    ->seconds(false)
                    ->after('start_time')
                    ->required(),
                TextInput::make('location')
                    ->label('Lokasi')
                    ->maxLength(150),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
