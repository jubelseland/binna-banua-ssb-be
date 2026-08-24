<?php

namespace App\Filament\App\Resources\Tournaments\Schemas;

use App\Enums\AgeCategory;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class TournamentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi turnamen')
                    ->description('Identitas utama event dan kelompok usia yang berpartisipasi.')
                    ->icon(Heroicon::OutlinedTrophy)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama turnamen')
                            ->placeholder('Contoh: Liga Bina Banua U-12')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        TextInput::make('location')
                            ->label('Lokasi')
                            ->placeholder('Contoh: Lapangan Utama Bina Banua')
                            ->maxLength(150),
                        Select::make('age_category')
                            ->label('Kategori usia')
                            ->options(AgeCategory::class)
                            ->searchable()
                            ->native(false)
                            ->placeholder('Pilih kategori usia')
                            ->required(),
                    ]),
                Section::make('Waktu dan status')
                    ->description('Tentukan periode dan tahap penyelenggaraan event.')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        DatePicker::make('start_date')
                            ->label('Tanggal mulai')
                            ->required(),
                        DatePicker::make('end_date')
                            ->label('Tanggal selesai')
                            ->afterOrEqual('start_date')
                            ->nullable(),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'upcoming' => 'Akan datang',
                                'ongoing' => 'Berlangsung',
                                'completed' => 'Selesai',
                            ])
                            ->default('upcoming')
                            ->native(false)
                            ->required(),
                    ]),
                Section::make('Struktur dan catatan')
                    ->description('Hubungkan event berjenjang dan simpan informasi tambahan untuk tim.')
                    ->icon(Heroicon::OutlinedRectangleGroup)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('parent_tournament_id')
                            ->label('Turnamen induk')
                            ->helperText('Opsional, untuk struktur zona → regional → nasional.')
                            ->relationship('parentTournament', 'name', fn (Builder $query): Builder => $query
                                ->where('tenant_id', auth()->user()?->tenant_id))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable(),
                        TextInput::make('external_source')
                            ->label('Penyelenggara / sumber eksternal')
                            ->placeholder('Contoh: Liga TopSkor')
                            ->maxLength(50),
                        Textarea::make('description')
                            ->label('Deskripsi dan catatan')
                            ->placeholder('Tuliskan informasi teknis, format pertandingan, atau catatan panitia.')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
