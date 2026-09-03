<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Resources\Squads\SquadResource;
use App\Imports\GlobalSquadStudentImport;
use App\Models\Squad;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions as SchemaActions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException as IlluminateValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\Failure;
use Maatwebsite\Excel\Validators\ValidationException;
use Throwable;
use UnitEnum;

class ListTeams extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string | UnitEnum | null $navigationGroup = 'Siswa';

    protected static ?string $navigationLabel = 'Import Siswa ke Tim';

    protected static ?string $title = 'Tim';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.app.pages.list-teams';

    public static function canAccess(): bool
    {
        return SquadResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->headerActions([
                Action::make('importStudentsGlobally')
                    ->label('Import Siswa ke Tim')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->modalHeading('Import Siswa ke Tim')
                    ->modalDescription('Gunakan satu template untuk memasukkan siswa ke banyak Tim. Kode Tim pada setiap baris menentukan Tim tujuan.')
                    ->modalWidth('3xl')
                    ->modalSubmitActionLabel('Import Siswa')
                    ->schema(static::globalImportForm())
                    ->visible(fn (): bool => static::canAssign())
                    ->action(function (array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        $file = $data['file'] ?? null;

                        if (! $file instanceof TemporaryUploadedFile) {
                            Notification::make()->danger()->title('File Excel tidak ditemukan')->send();

                            return;
                        }

                        $import = new GlobalSquadStudentImport($user);

                        try {
                            Excel::import($import, $file);
                        } catch (ValidationException $exception) {
                            $details = collect($exception->failures())
                                ->take(3)
                                ->map(fn (Failure $failure): string => "Baris {$failure->row()}: " . implode(', ', $failure->errors()))
                                ->implode(' | ');

                            Notification::make()
                                ->danger()
                                ->title('Import siswa ke Tim gagal')
                                ->body($details ?: 'Periksa kembali format dan isi file Excel.')
                                ->send();

                            return;
                        } catch (IlluminateValidationException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('Import siswa ke Tim gagal')
                                ->body(collect($exception->errors())->flatten()->take(3)->implode(' | '))
                                ->send();

                            return;
                        } catch (Throwable $exception) {
                            Log::error('Global squad student import failed.', ['exception' => $exception]);
                            Notification::make()->danger()->title('Import siswa ke Tim gagal')->body('Periksa kembali data Excel lalu coba lagi.')->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title('Import siswa ke Tim berhasil')
                            ->body("{$import->importedRows()} siswa berhasil dimasukkan ke Tim.")
                            ->send();
                    }),
            ])
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Tim')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Tim')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ageClass.name')
                    ->label('Kelompok Usia')
                    ->badge()
                    ->sortable(),
                TextColumn::make('ageClass.age')
                    ->label('Usia')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '-' : $state . ' tahun')
                    ->sortable(),
                TextColumn::make('active_members_count')
                    ->label('Siswa Aktif')
                    ->badge()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('viewTeam')
                    ->label('Lihat Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Squad $record): string => SquadResource::getUrl('view', ['record' => $record]))
                    ->visible(fn (Squad $record): bool => SquadResource::canView($record)),
                Action::make('exportStudents')
                    ->label('Export Siswa')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (Squad $record): string => route('teams.students.export', ['squad' => $record->getKey()]))
                    ->openUrlInNewTab()
                    ->visible(fn (): bool => SquadResource::canViewAny()),
            ]);
    }

    protected function getTableQuery(): Builder
    {
        return SquadResource::getEloquentQuery()
            ->with('ageClass')
            ->withCount([
                'memberships as active_members_count' => fn (Builder $query): Builder => $query->where('status', 'active'),
            ]);
    }

    private static function canAssign(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('squad.student.assign'));
    }

    /** @return array<int, Component> */
    private static function globalImportForm(): array
    {
        return [
            Section::make('1. Unduh template')
                ->description('Satu template dapat digunakan untuk banyak Tim. Hanya sheet pertama yang diproses.')
                ->schema([
                    SchemaActions::make([
                        Action::make('downloadTemplate')
                            ->label('Unduh Template Excel')
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->color('gray')
                            ->url(fn (): string => route('teams.students.global-import-template'), shouldOpenInNewTab: true),
                    ])->fullWidth(),
                ]),
            Section::make('2. Unggah file')
                ->description('Isi kode Tim dan salah satu identitas siswa: NISN atau email akun. Format XLSX, XLS, atau CSV; maksimal 10 MB.')
                ->schema([
                    FileUpload::make('file')
                        ->label('File Excel siswa')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                        ])
                        ->storeFiles(false)
                        ->maxSize(10240)
                        ->required()
                        ->helperText('Sheet pertama harus Data Siswa Tim. Sheet Contoh Data dan Petunjuk tidak diproses.'),
                ]),
        ];
    }
}
