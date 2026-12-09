<?php

namespace App\Filament\Resources\CaseTypes\Pages;

use App\Filament\Resources\CaseTypes\CaseTypeResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCaseType extends ViewRecord
{
    protected static string $resource = CaseTypeResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
