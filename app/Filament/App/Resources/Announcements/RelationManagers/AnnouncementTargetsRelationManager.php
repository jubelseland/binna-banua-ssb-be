<?php

namespace App\Filament\App\Resources\Announcements\RelationManagers;

use App\Actions\Announcement\SaveAnnouncementTarget;
use App\Models\Announcement;
use App\Models\AnnouncementTarget;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AnnouncementTargetsRelationManager extends RelationManager
{
    protected static string $relationship = 'targets';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $ownerRecord instanceof Announcement
            && $user instanceof User
            && (string) $ownerRecord->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission('announcement.update'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->formComponents());
    }

    public function table(Table $table): Table
    {
        $announcement = $this->getOwnerRecord();

        return $table
            ->columns([
                TextColumn::make('target_type')->label('Target')->badge(),
                TextColumn::make('target_id')->label('Target ID'),
            ])
            ->headerActions([
                Action::make('addTarget')
                    ->label('Tambah Target')
                    ->schema($this->formComponents())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (array $data) use ($announcement): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && $announcement instanceof Announcement, 403);

                        app(SaveAnnouncementTarget::class)($user, $announcement, $data);
                    }),
            ])
            ->recordActions([
                Action::make('deleteTarget')
                    ->label('Hapus')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip('Hapus target')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (AnnouncementTarget $record): void {
                        abort_unless(static::canManage(), 403);
                        abort_unless((string) $record->tenant_id === (string) auth()->user()?->tenant_id, 404);
                        $record->delete();
                    }),
            ]);
    }

    /** @return array<int, Component> */
    private function formComponents(): array
    {
        return [
            Select::make('target_type')->label('Target')->options([
                'all' => 'Semua',
                'role' => 'Role',
                'age_class' => 'Age Class',
                'squad' => 'Squad',
                'student' => 'Student',
                'employee' => 'Pegawai',
            ])->required(),
            TextInput::make('target_id')->label('Target ID')->nullable(),
        ];
    }

    private static function canManage(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('announcement.update'));
    }
}
