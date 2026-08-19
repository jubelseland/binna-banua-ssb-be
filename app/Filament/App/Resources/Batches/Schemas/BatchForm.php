<?php

namespace App\Filament\App\Resources\Batches\Schemas;

use App\Enums\AgeCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BatchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(100),
                Select::make('age_category')
                    ->label('Kategori usia')
                    ->options(AgeCategory::class)
                    ->required(),
                Select::make('coach_id')
                    ->label('Pelatih')
                    ->relationship('coach', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
