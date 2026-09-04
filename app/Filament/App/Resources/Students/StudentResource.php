<?php

namespace App\Filament\App\Resources\Students;

use App\Filament\App\Resources\Students\Pages\CreateStudent;
use App\Filament\App\Resources\Students\Pages\EditStudent;
use App\Filament\App\Resources\Students\Pages\ManageStudents;
use App\Filament\App\Resources\Students\Schemas\StudentForm;
use App\Filament\App\Resources\Students\Tables\StudentsTable;
use App\Filament\App\Resources\TenantResource;
use App\Filament\App\Widgets\StudentSummaryStats;
use App\Models\Student;
use App\Models\User;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * @extends \Filament\Resources\Resource<Student>
 */
class StudentResource extends TenantResource
{
    protected static ?string $model = Student::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string | UnitEnum | null $navigationGroup = 'Siswa';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Data Siswa';

    protected static ?string $modelLabel = 'siswa';

    protected static ?string $pluralModelLabel = 'siswa';

    protected static string $viewPermission = 'student.view';

    protected static ?string $createPermission = 'student.create';

    protected static ?string $updatePermission = 'student.update';

    protected static ?string $deletePermission = 'student.update';

    public static function form(Schema $schema): Schema
    {
        return StudentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStudents::route('/'),
            'create' => CreateStudent::route('/create'),
            'edit' => EditStudent::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\StudentGuardiansRelationManager::class,
            RelationManagers\StudentDocumentsRelationManager::class,
            RelationManagers\StudentScholarshipsRelationManager::class,
        ];
    }

    /** @return array<class-string> */
    public static function getWidgets(): array
    {
        return [StudentSummaryStats::class];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if (! $user instanceof User || $user->tenant_id === null) {
            return $query->whereKey('__no_tenant__');
        }

        $query->where('tenant_id', $user->tenant_id);

        if (static::isCoachScoped($user)) {
            $coachProfileId = $user->coachProfile?->getKey();

            if ($coachProfileId === null) {
                return $query->whereKey('__no_coach_scope__');
            }

            $query->whereHas('squadMemberships', function (Builder $membershipQuery) use ($coachProfileId): void {
                $membershipQuery
                    ->where('status', 'active')
                    ->whereHas('squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery
                        ->active()
                        ->where('coach_profile_id', $coachProfileId));
            });
        }

        return $query;
    }

    protected static function recordIsAccessible(Model $record): bool
    {
        return static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }
}
