<?php

namespace App\Filament\Resources\CaseEvents\Pages;

use App\Filament\Resources\CaseEvents\CaseEventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCaseEvent extends CreateRecord
{
    protected static string $resource = CaseEventResource::class;

    public function getTitle(): string
    {
        return 'Nueva actuación';
    }
}
