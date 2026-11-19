<?php

namespace App\Filament\App\Resources\Students\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\Students\StudentResource;
use App\Imports\StudentImport;
use App\Imports\StudentImportPreviewer;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Schemas\Components\Actions as SchemaActions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException as IlluminateValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\Failure;
use Maatwebsite\Excel\Validators\ValidationException;
use Throwable;

class ManageStudents extends ManageTenantRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = StudentResource::class;

    /** @var array<string, mixed> */
    public array $studentImportPreview = [];

    public ?string $studentImportPreviewError = null;

    public function canImportStudentPreview(): bool
    {
        return ($this->studentImportPreview['is_valid'] ?? false) === true;
    }

    public function refreshStudentImportPreview(mixed $file): void
    {
        if (is_array($file)) {
            $file = reset($file);
        }

        if (! $file instanceof TemporaryUploadedFile) {
            $this->studentImportPreview = [];
            $this->studentImportPreviewError = null;

            return;
        }

        $user = auth()->user();

        abort_unless($user instanceof User && StudentResource::canCreate(), 403);

        try {
            $this->studentImportPreview = app(StudentImportPreviewer::class)->preview($user, $file);
            $this->studentImportPreviewError = null;
        } catch (Throwable $exception) {
            Log::warning('Student import preview failed.', ['exception_class' => $exception::class]);
            $this->studentImportPreview = [];
            $this->studentImportPreviewError = 'File tidak dapat dibaca. Periksa format dan isi file Excel.';
        }
    }

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return StudentResource::getWidgets();
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 1;
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('createStudent')
                ->label('Tambah Siswa')
                ->icon(Heroicon::OutlinedPlus)
                ->url(StudentResource::getUrl('create'))
                ->visible(fn (): bool => StudentResource::canCreate()),
            Action::make('exportStudents')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('students.export', ['filters' => $this->getExportFilters()]), shouldOpenInNewTab: true)
                ->visible(fn (): bool => StudentResource::canViewAny()),
            Action::make('importStudents')
                ->label('Import Siswa')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Import Data Siswa')
                ->modalDescription('Unduh template, isi data siswa, lalu unggah file Excel. Periksa preview dan password sebelum mengimpor. Kolom bertanda * wajib diisi.')
                ->modalWidth('7xl')
                ->beforeFormFilled(function (): void {
                    $this->studentImportPreview = [];
                    $this->studentImportPreviewError = null;
                })
                ->modalSubmitActionLabel('Import Siswa')
                ->modalSubmitAction(fn (Action $action): Action => $action
                    ->disabled(fn (): bool => ! $this->canImportStudentPreview()))
                ->steps([
                    Step::make('Upload')
                        ->description('Unduh template dan unggah data siswa')
                        ->icon(Heroicon::OutlinedArrowUpTray)
                        ->schema([
                            Section::make('Unduh template')
                                ->description('Gunakan sheet Data Siswa untuk mengisi data. Sheet Contoh Data berisi contoh pengisian. Status siswa otomatis Diterima dan Aktif, lalu sistem membuat akun baru.')
                                ->schema([
                                    SchemaActions::make([
                                        Action::make('downloadTemplate')
                                            ->label('Unduh Template Excel')
                                            ->icon(Heroicon::OutlinedArrowDownTray)
                                            ->color('gray')
                                            ->url(route('students.import-template'), shouldOpenInNewTab: true),
                                    ])->fullWidth(),
                                ]),
                            Section::make('Unggah file')
                                ->description('Unggah sheet pertama setelah selesai diisi. Format XLSX, XLS, atau CSV; ukuran maksimal 10 MB.')
                                ->schema([
                                    FileUpload::make('file')
                                        ->label('File Excel siswa')
                                        ->live()
                                        ->afterStateUpdated(fn (mixed $state, ManageStudents $livewire): mixed => $livewire->refreshStudentImportPreview($state))
                                        ->acceptedFileTypes([
                                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                            'application/vnd.ms-excel',
                                            'text/csv',
                                        ])
                                        ->storeFiles(false)
                                        ->maxSize(10240)
                                        ->required()
                                        ->helperText('Sheet contoh dan petunjuk tidak diproses.'),
                                ]),
                        ]),
                    Step::make('Preview')
                        ->description('Tinjau data sebelum import')
                        ->icon(Heroicon::OutlinedEye)
                        ->schema([
                            SchemaView::make('filament.app.resources.students.import-preview')
                                ->viewData(fn (): array => [
                                    'preview' => $this->studentImportPreview,
                                    'previewError' => $this->studentImportPreviewError,
                                ]),
                        ]),
                    Step::make('Konfirmasi')
                        ->description('Konfirmasi sebelum menambahkan siswa')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->schema([
                            SchemaView::make('filament.app.resources.students.import-confirmation')
                                ->viewData(fn (): array => ['preview' => $this->studentImportPreview]),
                        ]),
                ])
                ->action(function (array $data, ManageStudents $livewire): void {
                    $user = auth()->user();

                    abort_unless($user instanceof User && StudentResource::canCreate(), 403);

                    $file = $data['file'] ?? null;

                    if (! $file instanceof TemporaryUploadedFile) {
                        Notification::make()
                            ->danger()
                            ->title('File Excel tidak ditemukan')
                            ->send();

                        return;
                    }

                    $preview = app(StudentImportPreviewer::class)->preview($user, $file);

                    if (! $preview['is_valid']) {
                        $livewire->studentImportPreview = $preview;

                        Notification::make()
                            ->danger()
                            ->title('Import siswa belum dapat dijalankan')
                            ->body('Perbaiki seluruh baris yang ditandai pada preview, lalu unggah kembali file yang sudah diperbaiki.')
                            ->send();

                        return;
                    }

                    $import = new StudentImport($user);

                    try {
                        Excel::import($import, $file);
                    } catch (ValidationException $exception) {
                        $details = collect($exception->failures())
                            ->take(3)
                            ->map(fn (Failure $failure): string => "Baris {$failure->row()}: " . implode(', ', $failure->errors()))
                            ->implode(' | ');

                        Notification::make()
                            ->danger()
                            ->title('Import siswa gagal')
                            ->body($details ?: 'Periksa kembali format dan isi file Excel.')
                            ->send();

                        return;
                    } catch (IlluminateValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Import siswa gagal')
                            ->body(collect($exception->errors())->flatten()->take(3)->implode(' | '))
                            ->send();

                        return;
                    } catch (Throwable $exception) {
                        Log::error('Student import failed.', ['exception' => $exception]);

                        Notification::make()
                            ->danger()
                            ->title('Import siswa gagal')
                            ->body('Periksa kembali data pada file Excel lalu coba lagi.')
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Import siswa berhasil')
                        ->body("{$import->importedRows()} siswa berhasil ditambahkan.")
                        ->send();

                    $livewire->studentImportPreview = [];
                    $livewire->studentImportPreviewError = null;
                    $livewire->dispatch('student-summary-updated');
                })
                ->visible(fn (): bool => StudentResource::canCreate()),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    protected function getExportFilters(): array
    {
        $filters = [];

        if (filled(data_get($this->tableFilters, 'date_range.from')) || filled(data_get($this->tableFilters, 'date_range.until'))) {
            $filters['date_range'] = [
                'from' => data_get($this->tableFilters, 'date_range.from'),
                'until' => data_get($this->tableFilters, 'date_range.until'),
            ];
        }

        foreach (['squad_id', 'age_group', 'registration_status', 'player_status'] as $filter) {
            if (filled(data_get($this->tableFilters, "{$filter}.value"))) {
                $filters[$filter] = [
                    'value' => data_get($this->tableFilters, "{$filter}.value"),
                ];
            }
        }

        return $filters;
    }
}
