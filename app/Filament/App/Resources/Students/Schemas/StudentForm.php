<?php

namespace App\Filament\App\Resources\Students\Schemas;

use App\Models\Student;
use App\Support\ImageStorage;
use App\Support\StudentPhotoStorage;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas siswa')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('name')
                                ->label('Nama lengkap')
                                ->required()
                                ->maxLength(150),
                            DatePicker::make('birth_date')
                                ->label('Tanggal lahir')
                                ->required(),
                            TextInput::make('nik')
                                ->label('NIK')
                                ->maxLength(32)
                                ->numeric(),
                            TextInput::make('nisn')
                                ->label('NISN')
                                ->maxLength(32)
                                ->numeric(),
                            Select::make('gender')
                                ->label('Jenis kelamin')
                                ->options([
                                    'male' => 'Laki-laki',
                                    'female' => 'Perempuan',
                                ])
                                ->nullable(),
                        ]),
                        Textarea::make('address')
                            ->label('Alamat')
                            ->rows(3)
                            ->columnSpanFull(),
                        FileUpload::make('photo_path')
                            ->label('Foto siswa')
                            ->image()
                            ->previewable(false)
                            ->disk('s3')
                            ->visibility('private')
                            ->maxSize(ImageStorage::MAX_SIZE_KB)
                            ->acceptedFileTypes(ImageStorage::acceptedMimeTypes())
                            ->helperText('Kosongkan jika tidak ingin mengubah foto. Foto akan dikompres ke WebP otomatis.')
                            ->saveUploadedFileUsing(function (TemporaryUploadedFile $file, ?Student $record): string {
                                $newPhotoPath = StudentPhotoStorage::store($file);

                                return $newPhotoPath;
                            })
                            ->dehydrateStateUsing(fn (mixed $state): mixed => ImageStorage::guardPath($state, 'students/photos'))
                            ->columnSpanFull(),
                    ]),
                Section::make('Pendaftaran dan status')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])->schema([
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
                        ]),
                        Textarea::make('registration_notes')
                            ->label('Catatan pendaftaran')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Akun')
                    ->schema([
                        self::accountField(),
                    ]),
            ]);
    }

    public static function accountField(): Select
    {
        return Select::make('user_id')
            ->label('Akun siswa')
            ->relationship(
                'user',
                'name',
                fn (Builder $query, ?Student $record): Builder => $query
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->whereExists(function (QueryBuilder $roleQuery): void {
                        $roleQuery
                            ->selectRaw('1')
                            ->from('user_roles')
                            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                            ->whereColumn('user_roles.user_id', 'users.id')
                            ->where('roles.tenant_id', auth()->user()?->tenant_id)
                            ->where('roles.code', 'siswa');
                    })
                    ->whereNotExists(function (QueryBuilder $roleQuery): void {
                        $roleQuery
                            ->selectRaw('1')
                            ->from('user_roles')
                            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                            ->whereColumn('user_roles.user_id', 'users.id')
                            ->where('roles.tenant_id', auth()->user()?->tenant_id)
                            ->where('roles.code', 'admin');
                    })
                    ->whereDoesntHave('employee')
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
            ->nullable()
            ->helperText('Hanya akun ber-role Siswa yang belum terhubung ke profil siswa.');
    }
}
