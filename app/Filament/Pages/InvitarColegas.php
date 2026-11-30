<?php

namespace App\Filament\Pages;

use App\Models\Firm;
use App\Services\ReferralProgram;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Programa de referidos: enlace para invitar colegas y lo ganado hasta ahora.
 */
class InvitarColegas extends Page
{
    protected string $view = 'filament.pages.invitar-colegas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?string $navigationLabel = 'Invitar colegas';

    protected static ?string $title = 'Invite colegas y gane meses gratis';

    protected static ?string $slug = 'invitar-colegas';

    protected static ?int $navigationSort = 90;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) $user?->isAdmin() && $user->firm_id !== null;
    }

    public function getFirm(): Firm
    {
        return auth()->user()->firm;
    }

    public function getReferralUrl(): string
    {
        return $this->getFirm()->referralUrl();
    }

    /**
     * @return array{registered: int, paid: int, months_earned: int, months_banked: int}
     */
    public function getStats(): array
    {
        return app(ReferralProgram::class)->statsFor($this->getFirm());
    }

    public function getShareMessage(): string
    {
        return 'Le recomiendo LegalWeb: vigila nuestros procesos en la Rama Judicial y SAMAI cada noche, '
            .'avisa por correo de cada actuación y cuenta los términos. Con mi enlace tiene '
            .ReferralProgram::DISCOUNT_PERCENT.' % de descuento en su primer pago: '.$this->getReferralUrl();
    }
}
