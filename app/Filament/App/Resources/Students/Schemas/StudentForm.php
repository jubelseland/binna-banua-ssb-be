<?php

namespace App\Filament\App\Resources\Students\Schemas;

use App\Models\Student;
use App\Support\StudentPhotoStorage;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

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
                DatePicker::make('birth_date')
                    ->label('Tanggal lahir')
                    ->required(),
                Select::make('gender')
                    ->label('Jenis kelamin')
                    ->options([
                        'male' => 'Laki-laki',
                        'female' => 'Perempuan',
                    ])
                    ->nullable(),
                Textarea::make('address')
                    ->label('Alamat')
                    ->rows(3)
                    ->columnSpanFull(),

                FileUpload::make('photo_path')
                    ->label('Foto siswa')
                    ->image()
                    ->previewable(false)
                    ->disk('s3')
                    ->visibility('public')
                    ->maxSize(5120)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/gif', 'image/webp'])
                    ->helperText('Kosongkan jika tidak ingin mengubah foto. Foto akan dikompres ke WebP otomatis.')
                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file, ?Student $record): string {
                        $newPhotoPath = StudentPhotoStorage::store($file);

                        return $newPhotoPath;
                    })
                    ->columnSpanFull(),

                DatePicker::make('join_date')
                    ->label('Tanggal bergabung')
                    ->nullable(),
                Select::make('registration_status')
                    ->label('Status pendaftaran')
                    ->options([
                        'draft' => 'Draft',
                        'submitted' => 'Diajukan',
                        'under_review' => 'Sedang ditinjau',
                        'accepted' => 'Diterima',
                        'rejected' => 'Ditolak',
                        'waitlisted' => 'Daftar tunggu',
                    ])
                    ->default('submitted')
                    ->required(),
                Select::make('player_status')
                    ->label('Status pemain')
                    ->options([
                        'pending' => 'Menunggu',
                        'active' => 'Aktif',
                        'inactive' => 'Tidak aktif',
                        'alumni' => 'Alumni',
                    ])
                    ->default('pending')
                    ->required(),
                Select::make('user_id')
                    ->label('Akun siswa')
                    ->relationship(
                        'user',
                        'name',
                        fn (Builder $query, ?Student $record): Builder => $query
                            ->where('tenant_id', auth()->user()?->tenant_id)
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
