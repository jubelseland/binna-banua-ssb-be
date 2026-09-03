<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Resources\Scholarships\ScholarshipResource;
use App\Models\Scholarship;
use App\Models\StudentScholarship;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ScholarshipStudents extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string | UnitEnum | null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Penerima Beasiswa';

    protected static ?string $title = 'Penerima Beasiswa';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.app.pages.scholarship-students';

    public static function canAccess(): bool
    {
        return ScholarshipResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.name')->label('Nama siswa')->searchable()->sortable(),
                TextColumn::make('student.nisn')->label('NISN')->searchable(),
                TextColumn::make('student.nik')->label('NIK')->searchable(),
                TextColumn::make('scholarship.name')->label('Kategori beasiswa')->badge()->searchable(),
                TextColumn::make('starts_on')->label('Mulai')->date()->sortable(),
                TextColumn::make('ends_on')->label('Selesai')->date()->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('scholarship_id')
                    ->label('Kategori beasiswa')
                    ->options(fn (): array => Scholarship::query()
                        ->where('tenant_id', auth()->user()?->tenant_id)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all()),
                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options(['1' => 'Aktif', '0' => 'Tidak aktif']),
            ]);
    }

    protected function getTableQuery(): Builder
    {
        $user = auth()->user();

        return StudentScholarship::query()
            ->where('tenant_id', $user instanceof User ? $user->tenant_id : '__no_tenant__')
            ->with(['student', 'scholarship']);
    }
}
