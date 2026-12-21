<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * Horario permitido para correos comerciales y de mercadeo (Ley 2300 de 2023): lunes a viernes
 * de 7:00 a. m. a 7:00 p. m. y sabados de 8:00 a. m. a 3:00 p. m., hora de Colombia.
 * Nunca domingos ni festivos. Los avisos de servicio (vencimientos, actuaciones, pagos) no aplican.
 */
class CommercialContactWindow
{
    public const DESCRIPTION = 'lunes a viernes de 7:00 a. m. a 7:00 p. m. y sábados de 8:00 a. m. a 3:00 p. m., excepto domingos y festivos';

    public function __construct(private JudicialCalendarService $calendar) {}

    public function isOpen(?Carbon $at = null): bool
    {
        $at = ($at ?? now())->copy()->setTimezone('America/Bogota');

        if ($at->isSunday() || $this->calendar->isHoliday($at)) {
            return false;
        }

        $minutes = $at->hour * 60 + $at->minute;

        if ($at->isSaturday()) {
            return $minutes >= 8 * 60 && $minutes < 15 * 60;
        }

        return $minutes >= 7 * 60 && $minutes < 19 * 60;
    }
}
