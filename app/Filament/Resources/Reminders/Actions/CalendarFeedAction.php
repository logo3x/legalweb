<?php

namespace App\Filament\Resources\Reminders\Actions;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;

/**
 * "Ver en mi calendario": muestra el enlace privado .ics del usuario y permite cambiarlo.
 */
class CalendarFeedAction
{
    public static function make(string $name = 'calendar_feed'): Action
    {
        return Action::make($name)
            ->label('Ver en mi calendario')
            ->icon('heroicon-o-calendar-days')
            ->color('gray')
            ->visible(fn (): bool => (bool) auth()->user()?->firm_id)
            ->modalIcon('heroicon-o-calendar-days')
            ->modalHeading('Sus fechas en Google Calendar, Outlook o el celular')
            ->modalWidth('2xl')
            ->modalContent(fn (): View => view('filament.modals.calendar-feed', [
                'url' => self::user()->calendarFeedUrl(),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cerrar')
            ->extraModalFooterActions([
                Action::make('regenerate_calendar_link')
                    ->label('Cambiar enlace')
                    ->color('danger')
                    ->link()
                    ->requiresConfirmation()
                    ->modalHeading('¿Cambiar el enlace del calendario?')
                    ->modalDescription('El enlace actual deja de funcionar. Tendrá que agregar el nuevo en su calendario.')
                    ->modalSubmitActionLabel('Cambiar enlace')
                    ->action(function (): void {
                        self::user()->regenerateCalendarToken();

                        Notification::make()
                            ->title('Enlace cambiado')
                            ->body('Abra de nuevo «Ver en mi calendario» para copiar el enlace nuevo.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    private static function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
