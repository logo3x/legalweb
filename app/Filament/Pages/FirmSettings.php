<?php

namespace App\Filament\Pages;

use App\Models\LegalAcceptance;
use App\Services\WhatsAppService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\HtmlString;
use UnitEnum;

class FirmSettings extends Page
{
    protected string $view = 'filament.pages.firm-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $navigationLabel = 'Mi Firma';

    protected static ?string $title = 'Mi Firma';

    protected static ?int $navigationSort = 30;

    public ?array $data = [];

    public function mount(): void
    {
        $firm = auth()->user()->firm;

        if (! $firm) {
            $this->redirect('/admin');

            return;
        }

        $this->form->fill([
            'name' => $firm->name,
            'nit' => $firm->nit,
            'legal_name' => $firm->legal_name,
            'email' => $firm->email ?? auth()->user()->email,
            'phone' => $firm->phone,
            'address' => $firm->address,
            'city' => $firm->city,
            'department' => $firm->department,
            'website' => $firm->website,
            'description' => $firm->description,
            'logo_path' => $firm->logo_path,
            'bank_name' => $firm->bank_name,
            'bank_account_type' => $firm->bank_account_type,
            'bank_account_number' => $firm->bank_account_number,
            'bank_account_holder' => $firm->bank_account_holder,
            'billing_notes' => $firm->billing_notes,
            'security_email_enabled' => DbSchema::hasColumn('users', 'security_email_enabled')
                ? (auth()->user()->getAttribute('security_email_enabled') ?? true)
                : true,
            'whatsapp_enabled' => DbSchema::hasColumn('users', 'whatsapp_enabled')
                && (bool) auth()->user()->getAttribute('whatsapp_enabled'),
            'whatsapp_phone' => DbSchema::hasColumn('users', 'whatsapp_phone')
                ? auth()->user()->getAttribute('whatsapp_phone')
                : null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Grid::make(3)
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                    ->schema([
                        Section::make('Logo')
                            ->description('Aparece en el panel, en los correos a sus clientes, en el portal del cliente y en los documentos y PDF que genera.')
                            ->columnSpan(1)
                            ->schema([
                                FileUpload::make('logo_path')
                                    ->label('Logo de la firma')
                                    ->image()
                                    ->disk('public')
                                    ->directory('logos')
                                    ->imageResizeMode('contain')
                                    ->imageResizeTargetWidth('800')
                                    ->imageResizeTargetHeight('400')
                                    ->maxSize(2048)
                                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                    ->helperText(new HtmlString(
                                        '<div style="font-size:12px;line-height:1.5;color:#475569;">'
                                        .'<strong style="color:#1E3A5F;">Recomendaciones:</strong><br>'
                                        .'&bull; <strong>Formato:</strong> PNG con fondo transparente (ideal) o JPG. Un logo WebP se ve en el panel, pero no sale en los PDF.<br>'
                                        .'&bull; <strong>Proporción:</strong> horizontal (ej. 600&times;200 px) o cuadrada (400&times;400 px).<br>'
                                        .'&bull; <strong>Resolución mínima:</strong> 400 px en su lado más largo.<br>'
                                        .'&bull; <strong>Tamaño máximo:</strong> 2 MB.<br>'
                                        .'&bull; Recorte el logo cerca del contenido (sin mucho espacio en blanco alrededor).'
                                        .'</div>'
                                    )),
                            ]),
                        Section::make('Datos principales')
                            ->columnSpan(2)
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nombre de la firma')
                                    ->placeholder('Ej: Rodríguez & Asociados')
                                    ->required()
                                    ->columnSpanFull(),
                                TextInput::make('email')
                                    ->label('Correo')
                                    ->email()
                                    ->required(),
                                TextInput::make('phone')
                                    ->label('Teléfono')
                                    ->tel()
                                    ->placeholder('Ej: 3101234567'),
                            ]),
                    ]),
                Section::make('Datos adicionales')
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                    ->description('Esta información es opcional. Puede completarla después. El NIT, la razón social, la ciudad y la dirección salen en sus cuentas de cobro y documentos.')
                    ->collapsible()
                    ->collapsed(fn () => auth()->user()->firm?->onboarding_completed ?? false)
                    ->columns(2)
                    ->schema([
                        TextInput::make('nit')
                            ->label('NIT'),
                        TextInput::make('legal_name')
                            ->label('Razón social'),
                        TextInput::make('city')
                            ->label('Ciudad')
                            ->placeholder('Ej: Bogotá'),
                        TextInput::make('department')
                            ->label('Departamento')
                            ->placeholder('Ej: Cundinamarca'),
                        TextInput::make('address')
                            ->label('Dirección')
                            ->columnSpanFull(),
                        TextInput::make('website')
                            ->label('Sitio web')
                            ->url()
                            ->placeholder('https://'),
                        Textarea::make('description')
                            ->label('Descripción')
                            ->placeholder('Áreas de práctica, experiencia, etc.')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),
                Section::make('Cuentas de cobro')
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                    ->description('Se imprimen en las cuentas de cobro que genera desde cada caso. Quien cobra es la firma: use el NIT (o su cédula si trabaja como persona natural) y la razón social de Datos adicionales.')
                    ->collapsible()
                    ->collapsed(fn (): bool => filled(auth()->user()->firm?->bank_account_number))
                    ->columns(2)
                    ->schema([
                        TextInput::make('bank_name')
                            ->label('Banco')
                            ->placeholder('Ej: Bancolombia')
                            ->maxLength(255),
                        Select::make('bank_account_type')
                            ->label('Tipo de cuenta')
                            ->options(['ahorros' => 'Ahorros', 'corriente' => 'Corriente']),
                        TextInput::make('bank_account_number')
                            ->label('Número de cuenta')
                            ->maxLength(40),
                        TextInput::make('bank_account_holder')
                            ->label('Titular de la cuenta')
                            ->placeholder('Si lo deja vacío se usa la razón social')
                            ->maxLength(255),
                        Textarea::make('billing_notes')
                            ->label('Notas al pie de la cuenta de cobro')
                            ->rows(3)
                            ->maxLength(1000)
                            ->helperText('Por ejemplo, su régimen tributario o la declaración para la retención en la fuente. Revise el texto con su contador: depende de su situación.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Seguridad de la cuenta')
                    ->description('Configuraciones relacionadas con su cuenta personal.')
                    ->visible(fn () => DbSchema::hasColumn('users', 'security_email_enabled'))
                    ->schema([
                        Toggle::make('security_email_enabled')
                            ->label('Recibir un correo cada vez que inicie sesión')
                            ->helperText('Le llegará un correo con la fecha, la IP y el navegador de cada inicio de sesión. Es una capa adicional de seguridad, como la que usan los bancos. Le recomendamos mantenerla activa.')
                            ->default(true)
                            ->live(),
                    ]),

                Section::make('Notificaciones por WhatsApp')
                    ->description('Reciba en su celular las alertas importantes: vencimientos, nuevas actuaciones de la Rama Judicial, documentos del cliente y accesos al portal.')
                    ->visible(fn () => WhatsAppService::isEnabled() && DbSchema::hasColumn('users', 'whatsapp_enabled'))
                    ->schema([
                        Placeholder::make('whatsapp_status')
                            ->label('')
                            ->content(fn (): HtmlString => app(WhatsAppService::class)->isConfigured()
                                ? new HtmlString('<span style="color:#15803d;font-weight:600;">El servicio de WhatsApp está activo en la plataforma.</span>')
                                : new HtmlString('<span style="color:#92400e;font-weight:600;">El servicio de WhatsApp aún no está activo en la plataforma. Puede dejar su número configurado y empezará a recibir mensajes cuando se active.</span>')),
                        Toggle::make('whatsapp_enabled')
                            ->label('Recibir notificaciones por WhatsApp')
                            ->live(),
                        TextInput::make('whatsapp_phone')
                            ->label('Celular de WhatsApp')
                            ->tel()
                            ->placeholder('Ej: 3001234567')
                            ->helperText('Número colombiano de 10 dígitos o internacional con indicativo (+57...).')
                            ->required(fn (Get $get): bool => (bool) $get('whatsapp_enabled'))
                            ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (filled($value) && ! WhatsAppService::normalizePhone($value)) {
                                    $fail('El número de celular no es válido.');
                                }
                            }),
                    ]),

                Section::make('Términos y condiciones')
                    ->description('Último paso: puede consultar estos documentos en cualquier momento al final del menú lateral.')
                    ->schema([
                        Checkbox::make('accept_terms')
                            ->label(new HtmlString(
                                'He leído y acepto los <a href="/portal/terminos" target="_blank" style="color: #3A86FF; text-decoration: underline;">Términos y Condiciones</a> y la <a href="/portal/privacidad" target="_blank" style="color: #3A86FF; text-decoration: underline;">Política de Privacidad y Tratamiento de Datos Personales</a>'
                            ))
                            ->required(fn () => ! (auth()->user()->firm?->onboarding_completed ?? false))
                            ->dehydrated(false)
                            ->visible(fn () => ! (auth()->user()->firm?->onboarding_completed ?? false))
                            ->validationMessages(['accepted' => 'Debe aceptar los términos y condiciones para continuar.']),
                    ])
                    ->visible(fn () => ! (auth()->user()->firm?->onboarding_completed ?? false)),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $firm = auth()->user()->firm;
        $wasOnboarding = ! $firm->onboarding_completed;
        unset($data['accept_terms']);

        // Campos personales del usuario (no de la firma).
        $userFields = [];
        if (array_key_exists('security_email_enabled', $data)) {
            $userFields['security_email_enabled'] = (bool) $data['security_email_enabled'];
            unset($data['security_email_enabled']);
        }
        if (array_key_exists('whatsapp_enabled', $data)) {
            $userFields['whatsapp_enabled'] = (bool) $data['whatsapp_enabled'];
            $userFields['whatsapp_phone'] = WhatsAppService::normalizePhone($data['whatsapp_phone'] ?? null);
            unset($data['whatsapp_enabled'], $data['whatsapp_phone']);
        }
        if (! empty($userFields)) {
            try {
                auth()->user()->update($userFields);
            } catch (\Throwable $e) {
                // Si la columna aun no existe en produccion (migracion pendiente),
                // ignoramos silenciosamente y seguimos guardando los datos de la firma.
            }
        }

        // Solo los administradores cambian los datos de la firma (nombre, correo, logo...),
        // que aparecen en el portal y en los correos a los clientes.
        if (! auth()->user()->isAdmin()) {
            Notification::make()->title('Preferencias guardadas')->success()->send();

            return;
        }

        $firm->update(array_merge($data, ['onboarding_completed' => true]));

        if ($wasOnboarding) {
            LegalAcceptance::create([
                'acceptor_type' => 'abogado',
                'acceptor_name' => auth()->user()->name,
                'acceptor_email' => auth()->user()->email,
                'document_type' => 'terminos_registro',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'user_id' => auth()->id(),
            ]);

            $this->js("
                Swal.fire({
                    icon: 'success',
                    title: '¡Bienvenido a LegalWeb!',
                    html: '<b>".e($firm->name)."</b> está lista.<br>Hemos cargado datos de ejemplo para que explore la plataforma.',
                    confirmButtonText: 'Comenzar',
                    confirmButtonColor: '#3A86FF',
                    showConfirmButton: true,
                    timer: 8000,
                    timerProgressBar: true,
                }).then(() => { window.location.href = '/admin'; });
            ");

            return;
        }

        Notification::make()
            ->title('Datos actualizados')
            ->success()
            ->send();
    }

    public function hasFormActionsInHeader(): bool
    {
        return false;
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Guardar')
                ->submit('save'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test_whatsapp')
                ->visible(fn (): bool => WhatsAppService::isEnabled())
                ->label('Probar WhatsApp')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->color('success')
                ->visible(fn (): bool => app(WhatsAppService::class)->isConfigured() && filled(auth()->user()->whatsapp_phone))
                ->requiresConfirmation()
                ->modalHeading('Enviar mensaje de prueba')
                ->modalDescription(fn (): string => 'Se enviará un WhatsApp de prueba a '.auth()->user()->whatsapp_phone.'. Si no tiene plantilla aprobada, el mensaje solo llega si usted escribió al número de LegalWeb en las últimas 24 horas.')
                ->action(function (WhatsAppService $whatsApp): void {
                    $user = auth()->user();

                    // Cada mensaje cuesta en Twilio: maximo 3 pruebas por hora por usuario.
                    $limiterKey = 'whatsapp-test:'.$user->id;
                    if (RateLimiter::tooManyAttempts($limiterKey, 3)) {
                        Notification::make()
                            ->title('Demasiadas pruebas')
                            ->body('Puede volver a probar en '.ceil(RateLimiter::availableIn($limiterKey) / 60).' minuto(s).')
                            ->warning()
                            ->send();

                        return;
                    }
                    RateLimiter::hit($limiterKey, 3600);

                    $sent = $whatsApp->sendTemplate(
                        $user->whatsapp_phone,
                        'reminder.due.lawyer',
                        [1 => $user->name, 2 => 'Mensaje de prueba', 3 => now()->format('d/m/Y H:i'), 4 => url('/admin')],
                        "LegalWeb - Hola {$user->name}, este es un mensaje de prueba. Sus notificaciones por WhatsApp están funcionando.",
                    );

                    Notification::make()
                        ->title($sent ? 'Mensaje enviado' : 'No se pudo enviar')
                        ->body($sent ? 'Revise su WhatsApp.' : 'Twilio rechazó el mensaje. El detalle quedó en el registro del sistema.')
                        ->status($sent ? 'success' : 'danger')
                        ->send();
                }),
            Action::make('replay_tour')
                ->label('Volver a ver el tour')
                ->icon('heroicon-o-academic-cap')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Reiniciar el tour guiado')
                ->modalDescription('Le mostraremos de nuevo el recorrido por las funciones principales de la plataforma.')
                ->modalSubmitActionLabel('Sí, mostrar el tour')
                ->action(function () {
                    try {
                        auth()->user()->update(['tour_completed_at' => null]);
                    } catch (\Throwable $e) {
                        // Si la columna no existe (falta migrar), igual disparamos el tour via query param
                    }
                    $this->redirect('/admin?tour=1');
                }),
        ];
    }
}
