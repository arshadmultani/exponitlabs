<?php

namespace App\Filament\Resources\FestivalCardTemplates\Pages;

use App\Filament\Resources\FestivalCardTemplates\FestivalCardTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFestivalCardTemplates extends ListRecords
{
    protected static string $resource = FestivalCardTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
