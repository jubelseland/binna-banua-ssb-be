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
                    ->schema($this->formComponents())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (array $data) use ($fromSquad): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && $fromSquad instanceof Squad, 403);

                        app(SquadProgressionService::class)->save($user, $fromSquad, $data);
                    }),
            ])
            ->recordActions([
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
                    $fromAge = $fromSquad instanceof Squad ? $fromSquad->ageClass?->age : null;

                    return Squad::query()
                        ->where('tenant_id', auth()->user()?->tenant_id)
                        ->when($fromAge !== null, fn (Builder $query): Builder => $query->whereHas('ageClass', fn (Builder $ageQuery): Builder => $ageQuery->where('age', $fromAge + 1)))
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

    private static function canPromote(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('promotion.execute'));
    }
}
