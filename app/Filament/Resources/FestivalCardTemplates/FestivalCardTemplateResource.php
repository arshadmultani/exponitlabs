<?php

namespace App\Filament\Resources\FestivalCardTemplates;

use App\Filament\Resources\FestivalCardTemplates\Pages\CreateFestivalCardTemplate;
use App\Filament\Resources\FestivalCardTemplates\Pages\EditFestivalCardTemplate;
use App\Filament\Resources\FestivalCardTemplates\Pages\ListFestivalCardTemplates;
use App\Filament\Resources\FestivalCardTemplates\Schemas\FestivalCardTemplateForm;
use App\Filament\Resources\FestivalCardTemplates\Tables\FestivalCardTemplatesTable;
use App\Models\FestivalCardTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FestivalCardTemplateResource extends Resource
{
    protected static ?string $model = FestivalCardTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PaintBrush;

    protected static string|UnitEnum|null $navigationGroup = 'Field Operations';

    protected static ?string $navigationLabel = 'Festival Card Studio';

    protected static ?string $modelLabel = 'Festival card template';

    protected static ?string $pluralModelLabel = 'Festival card templates';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return FestivalCardTemplateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FestivalCardTemplatesTable::configure($table);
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
            'index' => ListFestivalCardTemplates::route('/'),
            'create' => CreateFestivalCardTemplate::route('/create'),
            'edit' => EditFestivalCardTemplate::route('/{record}/edit'),
        ];
    }
}
