<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;

/**
 * Acceso con Google como opcion principal. Las cuentas se crean con Google (o por invitacion,
 * tambien con Google), asi que el correo y la contrasena solo los usa el superadmin; quedan
 * detras del enlace "Entrar con correo y contraseña" (/admin/login?con-clave=1).
 */
class Login extends BaseLogin
{
    public bool $withPassword = false;

    public function mount(): void
    {
        $this->withPassword = request()->boolean('con-clave');

        parent::mount();
    }

    public function content(Schema $schema): Schema
    {
        $google = View::make('filament.login-google-button')
            ->viewData(['withPassword' => $this->withPassword])
            ->visible(fn (): bool => blank($this->userUndertakingMultiFactorAuthentication));

        // Sin contrasena: Google arriba. Con contrasena: el formulario y luego Google.
        return $schema
            ->components([
                RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE),
                ...($this->withPassword ? [] : [$google]),
                $this->getFormContentComponent(),
                $this->getMultiFactorChallengeFormContentComponent(),
                ...($this->withPassword ? [$google] : []),
                RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER),
            ]);
    }

    public function getFormContentComponent(): Component
    {
        return parent::getFormContentComponent()
            ->visible(fn (): bool => $this->withPassword && blank($this->userUndertakingMultiFactorAuthentication));
    }
}
