<?php

namespace App\Filament\App\Resources\Squads\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\Squads\SquadResource;
use App\Filament\App\Widgets\TeamSummaryStats;
use App\Imports\GlobalSquadStudentImport;
use App\Imports\GlobalSquadStudentImportPreviewer;
use App\Models\Squad;
use App\Models\StudentSquadMembership;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions as SchemaActions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException as IlluminateValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\Failure;
use Maatwebsite\Excel\Validators\ValidationException;
use Throwable;

class ManageSquads extends ManageTenantRecords
{
    protected static string $resource = SquadResource::class;

    /** @var array<string, mixed> */
    public array $globalSquadStudentImportPreview = [];

    public ?string $globalSquadStudentImportPreviewError = null;

    public function canImportGlobalSquadStudentPreview(): bool
    {
        return ($this->globalSquadStudentImportPreview['is_valid'] ?? false) === true;
    }

    public function refreshGlobalSquadStudentImportPreview(mixed $file): void
    {
        if (is_array($file)) {
            $file = reset($file);
        }

        if (! $file instanceof TemporaryUploadedFile) {
            $this->globalSquadStudentImportPreview = [];
            $this->globalSquadStudentImportPreviewError = null;

            return;
        }

        $user = auth()->user();

        abort_unless($user instanceof User && static::canAssign(), 403);

        try {
            $this->globalSquadStudentImportPreview = app(GlobalSquadStudentImportPreviewer::class)->preview($user, $file);
            $this->globalSquadStudentImportPreviewError = null;
        } catch (Throwable $exception) {
            Log::warning('Global squad student import preview failed.', ['exception_class' => $exception::class]);
            $this->globalSquadStudentImportPreview = [];
            $this->globalSquadStudentImportPreviewError = 'File tidak dapat dibaca. Periksa format dan isi file Excel.';
        }
    }

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [TeamSummaryStats::class];
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 1;
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            ...parent::getHeaderActions(),
            Action::make('exportTeams')
                ->label('Export Data')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->modalHeading('Export Data Siswa berdasarkan Tim')
                ->modalDescription('Pilih semua Tim atau hanya Tim tertentu dari data yang tersedia.')
                ->modalSubmitActionLabel('Export')
                ->schema([
                    Radio::make('scope')
                        ->label('Pilihan Tim')
                        ->options([
                            'all' => 'Semua Tim',
                            'selected' => 'Pilih Tim tertentu',
                        ])
                        ->default('all')
                        ->live()
                        ->required(),
                    CheckboxList::make('squads')
                        ->label('Pilih Tim untuk export individu')
                        ->options(fn (): array => static::exportSquadOptions())
                        ->columns(2)
                        ->visible(fn (Get $get): bool => $get('scope') === 'selected')
                        ->required(fn (Get $get): bool => $get('scope') === 'selected'),
                ])
                ->visible(fn (): bool => SquadResource::canViewAny())
                ->action(function (array $data): void {
                    $parameters = [];

                    if (($data['scope'] ?? 'all') === 'selected') {
                        $parameters['squads'] = $data['squads'] ?? [];
                    }

                    redirect()->to(route('teams.students.export-all', $parameters));
                }),
            Action::make('importStudentsGlobally')
                ->label('Import Siswa ke Tim')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Import Siswa ke Tim')
                ->modalDescription('Gunakan satu template untuk memasukkan siswa ke banyak Tim. Kode Tim pada setiap baris menentukan Tim tujuan.')
                ->modalWidth('3xl')
                ->beforeFormFilled(function (): void {
                    $this->globalSquadStudentImportPreview = [];
                    $this->globalSquadStudentImportPreviewError = null;
                })
                ->modalSubmitActionLabel('Import Siswa')
                ->modalSubmitAction(fn (Action $action): Action => $action
                    ->disabled(fn (): bool => ! $this->canImportGlobalSquadStudentPreview()))
                ->steps([
                    Step::make('Upload')
                        ->description('Unduh template dan unggah data siswa ke Tim')
                        ->icon(Heroicon::OutlinedArrowUpTray)
                        ->schema(static::globalImportForm($this)),
                    Step::make('Preview')
                        ->description('Tinjau baris yang sesuai dan perlu diperbaiki')
                        ->icon(Heroicon::OutlinedEye)
                        ->schema([
                            SchemaView::make('filament.app.resources.squads.import-preview')
                                ->viewData(fn (): array => [
                                    'preview' => $this->globalSquadStudentImportPreview,
                                    'previewError' => $this->globalSquadStudentImportPreviewError,
                                ]),
                        ]),
                    Step::make('Konfirmasi')
                        ->description('Konfirmasi sebelum memasukkan siswa ke Tim')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->schema([
                            SchemaView::make('filament.app.resources.squads.import-confirmation')
                                ->viewData(fn (): array => ['preview' => $this->globalSquadStudentImportPreview]),
                        ]),
                ])
                ->visible(fn (): bool => static::canAssign())
                ->action(function (array $data, ManageSquads $livewire): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    $file = $data['file'] ?? null;

                    if (! $file instanceof TemporaryUploadedFile) {
                        Notification::make()->danger()->title('File Excel tidak ditemukan')->send();

                        return;
                    }

                    $preview = app(GlobalSquadStudentImportPreviewer::class)->preview($user, $file);

                    if (! $preview['is_valid']) {
                        $livewire->globalSquadStudentImportPreview = $preview;

                        Notification::make()
                            ->danger()
                            ->title('Import siswa ke Tim belum dapat dijalankan')
                            ->body('Perbaiki seluruh baris yang ditandai pada preview, lalu unggah kembali file yang sudah diperbaiki.')
                            ->send();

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
                            ->body($details ?: 'Periksa kembali data Excel lalu coba lagi.')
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
                        Notification::make()
                            ->danger()
                            ->title('Import siswa ke Tim gagal')
                            ->body('Periksa kembali data Excel lalu coba lagi.')
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Import siswa ke Tim berhasil')
                        ->body("{$import->importedRows()} siswa berhasil dimasukkan ke Tim.")
                        ->send();

                    $livewire->globalSquadStudentImportPreview = [];
                    $livewire->globalSquadStudentImportPreviewError = null;
                }),
        ];
    }

    /** @return array<string, string> */
    public static function exportSquadOptions(): array
    {
        return SquadResource::getEloquentQuery()
            ->select(['id', 'tenant_id', 'age_class_id', 'name'])
            ->with('ageClass:id,name,age')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(function (Squad $squad): array {
                $ageClass = $squad->ageClass;
                $label = $ageClass?->name ?? 'Kelompok usia belum diatur';

                if ($ageClass?->age !== null) {
                    $label .= ' (U-' . $ageClass->age . ')';
                }

                return [$squad->id => $squad->name . ' — ' . $label];
            })
            ->all();
    }

    protected function getTableQuery(): Builder
    {
        return SquadResource::getEloquentQuery()
            ->with('ageClass')
            ->withCount([
                'memberships as active_members_count' => fn (Builder $query): Builder => $query
                    ->where('status', StudentSquadMembership::STATUS_ACTIVE),
            ]);
    }

    private static function canAssign(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('squad.student.assign'));
    }

    /** @return array<int, Component> */
    private static function globalImportForm(ManageSquads $livewire): array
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
                ->description('Isi kode Tim dan kode siswa 6 angka dari Data Siswa. Kode siswa harus berasal dari Akademi yang sama dan bersifat tetap.')
                ->schema([
                    FileUpload::make('file')
                        ->label('File Excel siswa')
                        ->live()
                        ->afterStateUpdated(fn (mixed $state): mixed => $livewire->refreshGlobalSquadStudentImportPreview($state))
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                        ])
                        ->storeFiles(false)
                        ->maxSize(10240)
                        ->required()
                        ->helperText('Sheet pertama harus Data Siswa Tim. Gunakan Kode siswa dari daftar atau export Data Siswa. Sheet Contoh Data dan Petunjuk tidak diproses. Format: XLSX, XLS, CSV. Ukuran maksimal 10 MB.'),
                ]),
        ];
    }
}
