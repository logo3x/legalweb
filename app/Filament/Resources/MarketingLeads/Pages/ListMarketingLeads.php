<?php

namespace App\Filament\Resources\MarketingLeads\Pages;

use App\Filament\Resources\MarketingLeads\MarketingLeadResource;
use Filament\Resources\Pages\ListRecords;

class ListMarketingLeads extends ListRecords
{
    protected static string $resource = MarketingLeadResource::class;

    protected ?string $subheading = 'Personas que pidieron el resultado de la calculadora por correo y autorizaron recibir contenido. Quien se da de baja no debe recibir campañas.';
}
