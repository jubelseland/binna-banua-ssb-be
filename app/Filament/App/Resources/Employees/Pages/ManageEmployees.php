<?php

namespace App\Filament\App\Resources\Employees\Pages;

use App\Filament\App\Resources\Employees\EmployeeResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Imports\EmployeeImport;
use App\Imports\EmployeeImportPreviewer;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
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

class ManageEmployees extends ManageTenantRecords
{
    protected static string $resource = EmployeeResource::class;

    /** @var array<string, mixed> */
    public array $employeeImportPreview = [];

    public ?string $employeeImportPreviewError = null;

    public function canImportEmployeePreview(): bool
    {
        return ($this->employeeImportPreview['is_valid'] ?? false) === true;
    }

    public function refreshEmployeeImportPreview(mixed $file): void
    {
        if (is_array($file)) {
            $file = reset($file);
        }

        if (! $file instanceof TemporaryUploadedFile) {
            $this->employeeImportPreview = [];
            $this->employeeImportPreviewError = null;

            return;
        }

        $user = auth()->user();

        abort_unless($user instanceof User && EmployeeResource::canCreate(), 403);

        try {
            $this->employeeImportPreview = app(EmployeeImportPreviewer::class)->preview($user, $file);
            $this->employeeImportPreviewError = null;
        } catch (Throwable $exception) {
            Log::warning('Employee import preview failed.', ['exception_class' => $exception::class]);
            $this->employeeImportPreview = [];
            $this->employeeImportPreviewError = 'File tidak dapat dibaca. Periksa format dan isi file Excel.';
        }
    }

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return EmployeeResource::getWidgets();
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 1;
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('createEmployee')
                ->label('Tambah Official/Pelatih')
                ->icon(Heroicon::OutlinedPlus)
                ->url(EmployeeResource::getUrl('create'))
                ->visible(fn (): bool => EmployeeResource::canCreate()),
            Action::make('exportEmployees')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('employees.export', ['filters' => $this->getExportFilters()]), shouldOpenInNewTab: true)
                ->visible(fn (): bool => EmployeeResource::canViewAny()),
            Action::make('importEmployees')
                ->label('Import Official')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Import Data Official')
                ->modalDescription('Unduh template, gunakan contoh data sebagai panduan, lalu unggah file Excel. Kolom bertanda * wajib diisi. Import otomatis membuat akun Official baru.')
                ->modalWidth('7xl')
                ->beforeFormFilled(function (): void {
                    $this->employeeImportPreview = [];
                    $this->employeeImportPreviewError = null;
                })
                ->modalSubmitActionLabel('Import Official')
                ->modalSubmitAction(fn (Action $action): Action => $action
                    ->disabled(fn (): bool => ! $this->canImportEmployeePreview()))
                ->steps([
                    Step::make('Upload')
                        ->description('Unduh template dan unggah data Official')
                        ->icon(Heroicon::OutlinedArrowUpTray)
                        ->schema([
                            Section::make('Unduh template')
                                ->description('Template berisi sheet kosong, contoh data untuk semua pilihan utama, dan petunjuk pengisian.')
                                ->schema([
                                    SchemaActions::make([
                                        Action::make('downloadTemplate')
                                            ->label('Unduh Template Excel')
                                            ->icon(Heroicon::OutlinedArrowDownTray)
                                            ->color('gray')
                                            ->url(route('employees.import-template'), shouldOpenInNewTab: true),
                                    ])->fullWidth(),
                                ]),
                            Section::make('Unggah file')
                                ->description('Format yang didukung: XLSX, XLS, atau CSV. Ukuran maksimal 10 MB (tidak ada batas minimum).')
                                ->schema([
                                    FileUpload::make('file')
                                        ->label('File Excel Official')
                                        ->live()
                                        ->afterStateUpdated(fn (mixed $state, ManageEmployees $livewire): mixed => $livewire->refreshEmployeeImportPreview($state))
                                        ->acceptedFileTypes([
                                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                            'application/vnd.ms-excel',
                                            'text/csv',
                                        ])
                                        ->storeFiles(false)
                                        ->maxSize(10240)
                                        ->required()
                                        ->helperText('Unggah sheet pertama dari template setelah diisi. Sheet contoh tidak diproses.'),
                                ]),
                        ]),
                    Step::make('Preview')
                        ->description('Tinjau data dan akun sebelum import')
                        ->icon(Heroicon::OutlinedEye)
                        ->schema([
                            SchemaView::make('filament.app.resources.employees.import-preview')
                                ->viewData(fn (): array => [
                                    'preview' => $this->employeeImportPreview,
                                    'previewError' => $this->employeeImportPreviewError,
                                ]),
                        ]),
                    Step::make('Konfirmasi')
                        ->description('Konfirmasi sebelum menambahkan Official')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->schema([
                            SchemaView::make('filament.app.resources.employees.import-confirmation')
                                ->viewData(fn (): array => ['preview' => $this->employeeImportPreview]),
                        ]),
                ])
                ->action(function (array $data, ManageEmployees $livewire): void {
                    $user = auth()->user();

                    abort_unless($user instanceof User && EmployeeResource::canCreate(), 403);
                    $file = $data['file'] ?? null;

                    if (! $file instanceof TemporaryUploadedFile) {
                        Notification::make()->danger()->title('File Excel tidak ditemukan')->send();

                        return;
                    }

                    $preview = app(EmployeeImportPreviewer::class)->preview($user, $file);

                    if (! $preview['is_valid']) {
                        $livewire->employeeImportPreview = $preview;

                        Notification::make()
                            ->danger()
                            ->title('Import Official belum dapat dijalankan')
                            ->body('Perbaiki seluruh baris yang ditandai pada preview, lalu unggah ulang file yang sudah diperbaiki.')
                            ->send();

                        return;
                    }

                    $import = new EmployeeImport($user);

                    try {
                        Excel::import($import, $file);
                    } catch (ValidationException $exception) {
                        $details = collect($exception->failures())
                            ->take(3)
                            ->map(fn (Failure $failure): string => "Baris {$failure->row()}: " . implode(', ', $failure->errors()))
                            ->implode(' | ');

                        Notification::make()
                            ->danger()
                            ->title('Import Official gagal')
                            ->body($details ?: 'Periksa kembali format dan isi file Excel.')
                            ->send();

                        return;
                    } catch (IlluminateValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Import Official gagal')
                            ->body(collect($exception->errors())->flatten()->take(3)->implode(' | '))
                            ->send();

                        return;
                    } catch (Throwable $exception) {
                        Log::error('Employee import failed.', ['exception' => $exception]);

                        Notification::make()
                            ->danger()
                            ->title('Import Official gagal')
                            ->body('Periksa kembali data pada file Excel lalu coba lagi.')
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Import Official berhasil')
                        ->body("{$import->importedRows()} Official berhasil ditambahkan.")
                        ->send();

                    $livewire->employeeImportPreview = [];
                    $livewire->employeeImportPreviewError = null;
                    $livewire->dispatch('employee-summary-updated');
                })
                ->visible(fn (): bool => EmployeeResource::canCreate()),
        ];
    }

    /** @return array<string, array{value: mixed}> */
    protected function getExportFilters(): array
    {
        $filters = [];

        foreach (['status', 'employee_role', 'gender', 'religion'] as $filter) {
            $value = data_get($this->tableFilters, "{$filter}.value");

            if (filled($value)) {
                $filters[$filter] = ['value' => $value];
            }
        }

        return $filters;
    }
}
