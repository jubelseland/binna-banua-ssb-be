<?php

namespace App\Filament\App\Resources\Batches\Schemas;

use App\Enums\AgeCategory;
use App\Enums\UserRole;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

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
                    ->relationship(
                        'coach',
                        'name',
                        fn (Builder $query): Builder => $query
                            ->where('tenant_id', auth()->user()?->tenant_id)
                            ->whereHas('user', fn (Builder $userQuery): Builder => $userQuery
                                ->where('role', UserRole::Pelatih->value)),
                    )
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
