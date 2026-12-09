<?php

namespace App\Filament\Resources\Prospects\Pages;

use App\Filament\Resources\Prospects\ProspectResource;
use App\Services\ProspectCsvImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Storage;

class ManageProspects extends ManageRecords
{
    protected static string $resource = ProspectResource::class;

    protected ?string $subheading = 'Abogados, firmas e instituciones para contactar uno a uno. n8n le prepara cada día los mensajes y los seguimientos; los mensajes de LinkedIn los envía usted.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importCsv')
                ->label('Importar CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalHeading('Importar prospectos desde un CSV')
                ->modalDescription('Columnas: tipo, nombre, ciudad, email, telefono, sitio_web, linkedin_url, persona_cargo, fuente, nota. Las filas cuyo correo o institución ya existan se omiten.')
                ->modalSubmitActionLabel('Importar')
                ->schema([
                    FileUpload::make('file')
                        ->label('Archivo CSV')
                        ->disk('local')
                        ->directory('imports/prospects')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                        ->maxSize(2048)
                        ->required(),
                ])
                ->action(function (array $data, ProspectCsvImporter $importer): void {
                    $disk = Storage::disk('local');
                    $result = $importer->import($disk->path($data['file']));
                    $disk->delete($data['file']);

                    Notification::make()
                        ->title("Se agregaron {$result['created']} prospectos")
                        ->body(collect([
                            $result['skipped'] ? "{$result['skipped']} ya existían y se omitieron." : null,
                            $result['errors'] ? implode(' ', array_slice($result['errors'], 0, 5)) : null,
                        ])->filter()->implode(' ') ?: null)
                        ->{$result['errors'] ? 'warning' : 'success'}()
                        ->send();
                }),
            CreateAction::make()->label('Agregar prospecto'),
        ];
    }
}
