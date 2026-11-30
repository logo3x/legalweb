<?php

namespace App\Filament\Resources\Prospects\Pages;

use App\Filament\Resources\Prospects\ProspectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProspects extends ManageRecords
{
    protected static string $resource = ProspectResource::class;

    protected ?string $subheading = 'Abogados, firmas e instituciones para contactar uno a uno. n8n le prepara cada día los mensajes y los seguimientos; los mensajes de LinkedIn los envía usted.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Agregar prospecto'),
        ];
    }
}
