<?php

namespace App\Filament\Resources\CaseFlows\Pages;

use App\Filament\Resources\CaseFlows\CaseFlowResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

class ListCaseFlows extends ListRecords
{
    protected static string $resource = CaseFlowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nuevo flujo'),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Acerca de los flujos de proceso')
                    ->icon('heroicon-o-information-circle')
                    ->schema([
                        Text::make('Los flujos precargados siguen las etapas procesales de la legislación colombiana vigente: el Código General del Proceso (CGP), el Código Procesal del Trabajo (CPT), la Ley 906 de 2004 (sistema penal acusatorio), el CPACA (Ley 1437 de 2011), la Ley 1116 de 2006 (insolvencia) y la Ley 25 de 1992 (familia).')
                            ->color('neutral'),
                        Text::make('LegalWeb los mantiene al día y son los mismos para todas las firmas. Para usarlos, abra un caso y, en la pestaña «Etapas y términos», asígnele un flujo; si el proceso ya va avanzado, puede indicar en qué etapa está. Si le falta un flujo o una etapa, escríbanos a legalwebco@gmail.com.')
                            ->color('neutral'),
                    ])
                    ->collapsible()
                    ->compact(),
                $this->getTabsContentComponent(),
                EmbeddedTable::make(),
            ]);
    }
}
