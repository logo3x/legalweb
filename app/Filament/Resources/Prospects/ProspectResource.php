<?php

namespace App\Filament\Resources\Prospects;

use App\Filament\Resources\Prospects\Pages\ManageProspects;
use App\Models\Prospect;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Lista de prospeccion uno a uno y alianzas (solo superadmin).
 */
class ProspectResource extends Resource
{
    protected static ?string $model = Prospect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Super Admin';

    protected static ?string $modelLabel = 'Prospecto';

    protected static ?string $pluralModelLabel = 'Prospectos y alianzas';

    /**
     * Los nombres se muestran tal como estan escritos ("Flujos de proceso", no "Flujos De Proceso").
     */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Prospectos y alianzas';

    protected static ?int $navigationSort = 73;

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'superadmin';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Quién es')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label('Nombre')->required()->maxLength(255),
                        Select::make('type')->label('Tipo')->options(Prospect::TYPES)->default('abogado')->required()->native(false),
                        TextInput::make('organization')->label('Firma o institución')->maxLength(255),
                        TextInput::make('city')->label('Ciudad')->maxLength(80),
                        TextInput::make('specialty')->label('Especialidad o tema')->maxLength(120)
                            ->helperText('Ej.: laboral, familia, cobro de cartera. La IA lo usa para personalizar el mensaje.'),
                    ]),
                Section::make('Cómo contactarlo')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('channel')->label('Canal')->options(Prospect::CHANNELS)->default('linkedin')->required()->native(false),
                        TextInput::make('profile_url')->label('Perfil de LinkedIn o sitio web')->url()->maxLength(500),
                        TextInput::make('email')->label('Correo')->email()->maxLength(255)
                            ->helperText('Para instituciones, use el correo institucional publicado. A personas, solo si se lo dieron.'),
                        TextInput::make('phone')->label('Teléfono')->tel()->maxLength(40),
                    ]),
                Section::make('Seguimiento')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('status')->label('Estado')->options(Prospect::STATUSES)->default('por_contactar')->required()->native(false),
                        DatePicker::make('next_follow_up_at')->label('Próximo contacto')
                            ->helperText('Por contactar: no antes de esta fecha. Contactado: día del siguiente seguimiento.'),
                        TextInput::make('discount_code')->label('Cupón para aliados')->maxLength(40)
                            ->helperText('Créelo antes en «Códigos de descuento». Se incluye en la propuesta.'),
                        Textarea::make('notes')->label('Notas')->rows(3)->columnSpanFull()
                            ->helperText('Contexto útil: dónde lo conoció, qué le interesa. La IA lo usa para el mensaje.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable()
                    ->description(fn (Prospect $record): ?string => $record->organization),
                TextColumn::make('type')->label('Tipo')->badge()
                    ->formatStateUsing(fn (string $state): string => Prospect::TYPES[$state] ?? $state),
                TextColumn::make('city')->label('Ciudad')->searchable()->toggleable(),
                TextColumn::make('channel')->label('Canal')
                    ->formatStateUsing(fn (string $state): string => Prospect::CHANNELS[$state] ?? $state),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn (string $state): string => Prospect::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'aliado', 'cliente' => 'success',
                        'respondio', 'reunion' => 'info',
                        'contactado' => 'warning',
                        'descartado' => 'gray',
                        default => 'primary',
                    }),
                TextColumn::make('contact_count')->label('Mensajes')->formatStateUsing(fn (int $state): string => $state.' de '.Prospect::MAX_CONTACTS),
                TextColumn::make('next_follow_up_at')->label('Próximo contacto')->date('d/m/Y')->sortable()->placeholder('—'),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(Prospect::STATUSES),
                SelectFilter::make('type')->label('Tipo')->options(Prospect::TYPES),
            ])
            ->recordActions([
                Action::make('responded')
                    ->label('Respondió')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->color('info')
                    ->visible(fn (Prospect $record): bool => $record->status === 'contactado')
                    ->action(function (Prospect $record): void {
                        $record->update(['status' => 'respondio', 'next_follow_up_at' => null]);
                        Notification::make()->title('Marcado como «Respondió». Ya no recibirá seguimientos automáticos.')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make()
                    ->label('Borrar datos')
                    ->modalDescription('Úselo si la persona no quiere ser contactada: se borran todos sus datos de la lista.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProspects::route('/'),
        ];
    }
}
