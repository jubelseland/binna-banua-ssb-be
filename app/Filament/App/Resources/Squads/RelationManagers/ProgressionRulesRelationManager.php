<?php

namespace App\Filament\App\Resources\Squads\RelationManagers;

use App\Actions\Promotion\ExecuteManualSquadPromotion;
use App\Models\Squad;
use App\Models\SquadProgressionRule;
use App\Models\StudentSquadMembership;
use App\Models\User;
use App\Services\SquadProgressionService;
use App\Support\TenantTimezone;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class ProgressionRulesRelationManager extends RelationManager
{
    protected static string $relationship = 'progressionRulesFrom';

    protected static ?string $title = 'Jalur Kenaikan';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $ownerRecord instanceof Squad
            && $user instanceof User
            && (string) $ownerRecord->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission('squad.progression.manage'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->formComponents());
    }

    public function table(Table $table): Table
    {
        $fromSquad = $this->getOwnerRecord();

        return $table
            ->columns([
                TextColumn::make('toSquad.name')->label('Tim tujuan'),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->orderByDesc('is_active')
                ->orderByDesc('id'))
            ->headerActions([
                Action::make('addRule')
                    ->label('Tambah jalur kenaikan')
                    ->modalWidth('4xl')
                    ->schema($this->formComponents())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (array $data) use ($fromSquad): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && $fromSquad instanceof Squad, 403);

                        app(SquadProgressionService::class)->save($user, $fromSquad, $data);
                    }),
            ])
            ->recordActions([
                Action::make('viewReadyStudents')
                    ->label('Lihat siswa siap')
                    ->icon(Heroicon::OutlinedListBullet)
                    ->modalHeading(fn (SquadProgressionRule $record): string => 'Siswa siap naik ke ' . ($record->toSquad?->name ?? 'tim tujuan'))
                    ->modalDescription('Daftar siswa aktif di tim asal yang usianya sesuai dengan kelompok usia tim tujuan.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->schema([
                        Placeholder::make('ready_students')
                            ->label('Siswa yang siap dipindahkan')
                            ->content(fn (SquadProgressionRule $record): HtmlString => $fromSquad instanceof Squad
                                ? static::readyStudentTable($fromSquad, $record)
                                : new HtmlString('<p class="text-sm text-gray-500">Tidak ada siswa siap naik.</p>')),
                    ])
                    ->visible(fn (SquadProgressionRule $record): bool => $record->is_active),
                Action::make('editRule')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit jalur kenaikan')
                    ->schema($this->formComponents())
                    ->fillForm(fn (SquadProgressionRule $record): array => $record->toArray())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (SquadProgressionRule $record, array $data) use ($fromSquad): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && $fromSquad instanceof Squad, 403);

                        app(SquadProgressionService::class)->save($user, $fromSquad, $data, $record);
                    }),
                Action::make('manualPromotion')
                    ->label('Kenaikan manual')
                    ->icon(Heroicon::OutlinedArrowUpCircle)
                    ->color('success')
                    ->modalHeading('Kenaikan tim manual')
                    ->modalDescription('Gunakan sebagai backup jika kenaikan otomatis belum memindahkan siswa dari tim asal ke tim tujuan.')
                    ->modalSubmitActionLabel('Pindahkan siswa')
                    ->schema($this->manualPromotionFormComponents())
                    ->requiresConfirmation()
                    ->visible(fn (SquadProgressionRule $record): bool => $record->is_active && static::canPromote())
                    ->action(function (SquadProgressionRule $record, array $data) use ($fromSquad): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && $fromSquad instanceof Squad, 403);

                        $count = app(ExecuteManualSquadPromotion::class)($user, $fromSquad, $record, $data);

                        Notification::make()
                            ->success()
                            ->title("Kenaikan manual selesai: {$count} siswa")
                            ->send();
                    }),
                Action::make('deleteRule')
                    ->label('Hapus')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip('Hapus jalur kenaikan')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (SquadProgressionRule $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        app(SquadProgressionService::class)->delete($user, $record);
                    }),
            ]);
    }

    /** @return array<int, Component> */
    private function formComponents(): array
    {
        return [
            Select::make('to_squad_id')
                ->label('Tim tujuan')
                ->options(function (): array {
                    $fromSquad = $this->getOwnerRecord();
                    $fromAge = $fromSquad instanceof Squad
                        ? $fromSquad->loadMissing('ageClass')->ageClass?->age
                        : null;

                    if (! $fromSquad instanceof Squad || $fromAge === null) {
                        return [];
                    }

                    return Squad::query()
                        ->where('tenant_id', auth()->user()?->tenant_id)
                        ->where('is_active', true)
                        ->whereHas('ageClass', fn (Builder $ageQuery): Builder => $ageQuery->where('age', $fromAge + 1))
                        ->with('ageClass')
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(function (Squad $squad): array {
                            $ageClass = $squad->ageClass;
                            $ageLabel = $ageClass?->name ?? 'Kelompok usia belum diatur';

                            if ($ageClass?->age !== null) {
                                $ageLabel .= ' (U-' . $ageClass->age . ')';
                            }

                            return [$squad->id => $squad->name . ' — ' . $ageLabel];
                        })
                        ->all();
                })
                ->searchable()
                ->preload()
                ->required(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ];
    }

    private static function canManage(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('squad.progression.manage'));
    }

    /** @return array<int, Component> */
    private function manualPromotionFormComponents(): array
    {
        $squad = $this->getOwnerRecord();

        return [
            CheckboxList::make('student_ids')
                ->label('Siswa yang dinaikkan')
                ->options(fn (): array => $squad instanceof Squad ? static::activeStudentOptions($squad) : [])
                ->helperText('Pilih siswa yang belum berhasil dipindahkan oleh proses otomatis.')
                ->bulkToggleable()
                ->columns(2)
                ->required(),
            DatePicker::make('starts_at')
                ->label('Tanggal efektif')
                ->default(fn (): string => TenantTimezone::todayForUser(auth()->user())->toDateString())
                ->required(),
            Textarea::make('notes')
                ->label('Catatan')
                ->rows(3),
        ];
    }

    /** @return array<string, string> */
    private static function activeStudentOptions(Squad $squad): array
    {
        return StudentSquadMembership::query()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->where('squad_id', $squad->getKey())
            ->where('status', StudentSquadMembership::STATUS_ACTIVE)
            ->with('student')
            ->get()
            ->sortBy(fn (StudentSquadMembership $membership): string => (string) $membership->student?->name)
            ->mapWithKeys(fn (StudentSquadMembership $membership): array => [
                $membership->student_id => $membership->student?->name ?? 'Siswa tidak ditemukan',
            ])
            ->all();
    }

    /** @return array<int, array{student_name: string, age: int, birth_date: string|null}> */
    private static function readyStudentRows(Squad $fromSquad, SquadProgressionRule $rule): array
    {
        $user = auth()->user();

        if (! $user instanceof User || (string) $fromSquad->tenant_id !== (string) $user->tenant_id) {
            return [];
        }

        $targetSquad = Squad::query()
            ->where('tenant_id', $user->tenant_id)
            ->whereKey($rule->to_squad_id)
            ->with('ageClass')
            ->first();
        $targetAge = $targetSquad?->ageClass?->age;

        if ($targetSquad === null || $targetAge === null) {
            return [];
        }

        return StudentSquadMembership::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('squad_id', $fromSquad->getKey())
            ->where('status', StudentSquadMembership::STATUS_ACTIVE)
            ->with('student')
            ->get()
            ->filter(fn (StudentSquadMembership $membership): bool => $membership->student?->birth_date?->age === $targetAge)
            ->sortBy(fn (StudentSquadMembership $membership): string => (string) $membership->student?->name)
            ->map(fn (StudentSquadMembership $membership): array => [
                'student_name' => (string) $membership->student?->name,
                'age' => (int) $membership->student?->birth_date?->age,
                'birth_date' => $membership->student?->birth_date?->toDateString(),
            ])
            ->values()
            ->all();
    }

    private static function readyStudentTable(Squad $fromSquad, SquadProgressionRule $rule): HtmlString
    {
        $rows = static::readyStudentRows($fromSquad, $rule);

        if ($rows === []) {
            return new HtmlString('<p class="text-sm text-gray-500">Tidak ada siswa siap naik.</p>');
        }

        $tableRows = collect($rows)
            ->map(fn (array $row): string => '<tr class="border-b border-gray-200 dark:border-gray-700">'
                . '<td class="px-3 py-2">' . e($row['student_name']) . '</td>'
                . '<td class="px-3 py-2">' . e((string) $row['age']) . ' tahun</td>'
                . '<td class="px-3 py-2">' . e($row['birth_date'] ?? '-') . '</td>'
                . '</tr>')
            ->implode('');

        return new HtmlString(
            '<div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">'
            . '<table class="w-full text-left text-sm">'
            . '<thead class="bg-gray-50 dark:bg-gray-800">'
            . '<tr>'
            . '<th class="px-3 py-2 font-medium">Nama siswa</th>'
            . '<th class="px-3 py-2 font-medium">Usia</th>'
            . '<th class="px-3 py-2 font-medium">Tanggal lahir</th>'
            . '</tr>'
            . '</thead>'
            . '<tbody>' . $tableRows . '</tbody>'
            . '</table>'
            . '</div>',
        );
    }

    private static function canPromote(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('promotion.execute'));
    }
}
