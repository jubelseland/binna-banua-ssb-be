<?php

namespace App\Filament\App\Resources\Violations\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ViolationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pihak terkait')
                    ->description('Pelaku dan korban dicatat terpisah agar pembinaan dapat dilakukan secara tepat.')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('student_id')
                            ->label('Siswa pelaku')
                            ->relationship('student', 'name', fn (Builder $query): Builder => $query
                                ->where('tenant_id', auth()->user()?->tenant_id))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->disabledOn('edit'),
                        Select::make('victim_student_id')
                            ->label('Siswa korban')
                            ->relationship('victimStudent', 'name', fn (Builder $query): Builder => $query
                                ->where('tenant_id', auth()->user()?->tenant_id))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->disabledOn('edit'),
                        TextInput::make('category')
                            ->label('Kategori pelanggaran')
                            ->helperText('Contoh: indisipliner, bullying, atau etika & sportivitas. Admin dapat menambah kategori lain.')
                            ->placeholder('Contoh: bullying')
                            ->required()
                            ->maxLength(30)
                            ->disabledOn('edit')
                            ->columnSpanFull(),
                    ]),
                Section::make('Kronologi kejadian')
                    ->description('Catat fakta kejadian secara objektif dan privat.')
                    ->icon(Heroicon::OutlinedShieldExclamation)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('severity')
                            ->label('Tingkat keparahan')
                            ->options([
                                'ringan' => 'Ringan',
                                'sedang' => 'Sedang',
                                'berat' => 'Berat',
                            ])
                            ->native(false)
                            ->required()
                            ->disabledOn('edit'),
                        DatePicker::make('incident_date')
                            ->label('Tanggal kejadian')
                            ->required()
                            ->disabledOn('edit'),
                        Textarea::make('description')
                            ->label('Deskripsi kejadian')
                            ->placeholder('Jelaskan kronologi secara singkat, jelas, dan objektif.')
                            ->required()
                            ->rows(5)
                            ->columnSpanFull()
                            ->disabledOn('edit'),
                    ]),
                Section::make('Tindak lanjut dan pembinaan')
                    ->description('Catat langkah pembinaan dan perbarui status penanganan sampai selesai.')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Textarea::make('action_taken')
                            ->label('Tindak lanjut / pembinaan')
                            ->placeholder('Contoh: teguran tertulis dan pemanggilan orang tua.')
                            ->rows(4)
                            ->columnSpanFull(),
                        Select::make('status')
                            ->label('Status penanganan')
                            ->options([
                                'dalam_proses' => 'Dalam proses',
                                'selesai' => 'Selesai',
                            ])
                            ->default('dalam_proses')
                            ->native(false)
                            ->required(),
                    ]),
            ]);
    }
}
