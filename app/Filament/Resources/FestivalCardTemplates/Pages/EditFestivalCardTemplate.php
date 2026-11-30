<?php

namespace App\Filament\Resources\FestivalCardTemplates\Pages;

use App\Filament\Resources\FestivalCardTemplates\FestivalCardTemplateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFestivalCardTemplate extends EditRecord
{
    protected static string $resource = FestivalCardTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (empty($data['image_path'])) {
            unset($data['image_path']);
        }

        return $data;
    }
}
