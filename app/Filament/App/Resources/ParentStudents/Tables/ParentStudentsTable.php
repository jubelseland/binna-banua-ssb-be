<?php

namespace App\Filament\App\Resources\ParentStudents\Tables;

use App\Models\ParentStudent;
use App\Models\User;
use App\Services\ParentStudentService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ParentStudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Orang tua / wali')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('relation')
                    ->label('Relasi')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'ayah' => 'Ayah',
                        'ibu' => 'Ibu',
                        'wali' => 'Wali',
                        default => '—',
                    }),
                IconColumn::make('is_primary_contact')
                    ->label('Kontak utama')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('sendCredentials')
                    ->label('Buat kredensial lokal')
                    ->icon(Heroicon::OutlinedKey)
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (ParentStudent $record): bool => (bool) $record->is_primary_contact)
                    ->action(function (ParentStudent $record): void {
                        /** @var User $user */
                        $user = auth()->user();
                        $result = app(ParentStudentService::class)->sendCredentials($user, (string) $record->getKey());

                        Notification::make()
                            ->success()
                            ->title('Kredensial lokal berhasil dibuat')
                            ->body("Login: {$result['login']}\nPassword sementara: {$result['temporary_password']}")
                            ->persistent()
                            ->send();
                    }),
                DeleteAction::make()
                    ->action(function (ParentStudent $record): void {
                        /** @var User $user */
                        $user = auth()->user();
                        app(ParentStudentService::class)->delete($user, (string) $record->getKey());
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
