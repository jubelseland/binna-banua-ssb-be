<?php

namespace App\Filament\App\Resources\ParentStudents;

use App\Filament\App\Resources\ParentStudents\Pages\CreateParentStudent;
use App\Filament\App\Resources\ParentStudents\Pages\EditParentStudent;
use App\Filament\App\Resources\ParentStudents\Pages\ListParentStudents;
use App\Filament\App\Resources\ParentStudents\Schemas\ParentStudentForm;
use App\Filament\App\Resources\ParentStudents\Tables\ParentStudentsTable;
use App\Models\ParentStudent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ParentStudentResource extends Resource
{
    protected static ?string $model = ParentStudent::class;

    protected static bool $isScopedToTenant = false;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string | UnitEnum | null $navigationGroup = 'Data Master';

    protected static ?string $navigationLabel = 'Relasi orang tua';

    protected static ?string $modelLabel = 'relasi orang tua';

    protected static ?string $pluralModelLabel = 'relasi orang tua';

    public static function form(Schema $schema): Schema
    {
        return ParentStudentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ParentStudentsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('student', function (Builder $query): void {
                $query
                    ->where('students.tenant_id', auth()->user()?->tenant_id)
                    ->whereNull('students.deleted_at');
            })
            ->with([
                'user:id,tenant_id,name,email,phone,role',
                'student:id,tenant_id,user_id,name',
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListParentStudents::route('/'),
            'create' => CreateParentStudent::route('/create'),
            'edit' => EditParentStudent::route('/{record}/edit'),
        ];
    }
}
