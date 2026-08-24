<?php

namespace App\Filament\App\Resources\SkillAssessments;

use App\Filament\App\Resources\SkillAssessments\Pages\ListSkillAssessments;
use App\Filament\App\Resources\SkillAssessments\Schemas\SkillAssessmentForm;
use App\Filament\App\Resources\SkillAssessments\Tables\SkillAssessmentsTable;
use App\Models\SkillAssessment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SkillAssessmentResource extends Resource
{
    protected static ?string $model = SkillAssessment::class;

    protected static string | UnitEnum | null $navigationGroup = 'Kegiatan SSB';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?string $navigationLabel = 'Perkembangan skill';

    protected static ?string $modelLabel = 'penilaian skill';

    protected static ?string $pluralModelLabel = 'penilaian skill';

    public static function form(Schema $schema): Schema
    {
        return SkillAssessmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SkillAssessmentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSkillAssessments::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['student:id,tenant_id,name', 'coach:id,tenant_id,name'])
            ->where('tenant_id', auth()->user()?->tenant_id);
    }
}
