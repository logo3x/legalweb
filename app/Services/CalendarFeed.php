<?php

namespace App\Services;

use App\Filament\Resources\LegalCases\LegalCaseResource;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Calendario (iCalendar, RFC 5545) con los terminos y recordatorios de un usuario, para suscribirse
 * desde Google Calendar, Outlook o el celular. Debe generarse con el usuario autenticado: los
 * permisos (FirmScope y permisos por caso) son los mismos del panel.
 */
class CalendarFeed
{
    private const TYPE_LABELS = [
        'audiencia' => 'Audiencia',
        'vencimiento' => 'Vencimiento',
        'reunion' => 'Reunión',
        'tarea' => 'Tarea',
    ];

    public function __construct(private CasePendingSummary $pending) {}

    public function build(User $user): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//LegalWeb//Calendario//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escape('LegalWeb · '.($user->firm?->name ?? $user->name)),
            'X-WR-TIMEZONE:America/Bogota',
            'REFRESH-INTERVAL;VALUE=DURATION:PT1H',
            'X-PUBLISHED-TTL:PT1H',
        ];

        foreach ($this->termEvents($user) as $event) {
            array_push($lines, ...$event);
        }

        foreach ($this->reminderEvents() as $event) {
            array_push($lines, ...$event);
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    /**
     * Terminos de las etapas en curso (los mismos de la pagina Vencimientos), como eventos de dia completo.
     *
     * @return list<list<string>>
     */
    private function termEvents(User $user): array
    {
        return $this->pending->deadlinesFor($user, 365)
            ->where('kind', 'termino')
            ->map(fn (array $item): array => $this->event(
                uid: 'termino-'.md5($item['case_number'].'|'.$item['title']),
                summary: 'Vence término: '.$item['title'].' ('.$item['case_number'].')',
                description: trim($item['detail']."\n".$item['case_url']),
                url: $item['case_url'],
                start: $item['date'],
                allDay: true,
            ))
            ->values()
            ->all();
    }

    /**
     * Recordatorios pendientes que el usuario ve en el panel, desde 30 dias atras hasta un ano adelante.
     *
     * @return list<list<string>>
     */
    private function reminderEvents(): array
    {
        return Reminder::query()
            ->with('legalCase')
            ->where('is_completed', false)
            ->whereBetween('due_date', [now()->subDays(30)->startOfDay(), now()->addYear()])
            ->orderBy('due_date')
            ->limit(500)
            ->get()
            ->map(function (Reminder $reminder): array {
                $case = $reminder->legalCase;
                $caseUrl = $case ? LegalCaseResource::getUrl('view', ['record' => $case]) : null;
                $label = self::TYPE_LABELS[$reminder->type] ?? 'Recordatorio';
                $allDay = $reminder->due_date->format('H:i') === '00:00';

                return $this->event(
                    uid: 'recordatorio-'.$reminder->id,
                    summary: $label.': '.$reminder->title.($case ? ' ('.$case->case_number.')' : ''),
                    description: trim(implode("\n", array_filter([$reminder->description, $case?->title, $caseUrl]))),
                    url: $caseUrl,
                    start: $reminder->due_date,
                    allDay: $allDay,
                );
            })
            ->all();
    }

    /**
     * @return list<string>
     */
    private function event(string $uid, string $summary, string $description, ?string $url, Carbon $start, bool $allDay): array
    {
        $lines = [
            'BEGIN:VEVENT',
            'UID:'.$uid.'@legalweb.com.co',
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
        ];

        if ($allDay) {
            $lines[] = 'DTSTART;VALUE=DATE:'.$start->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:'.$start->copy()->addDay()->format('Ymd');
        } else {
            $lines[] = 'DTSTART:'.$start->copy()->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTEND:'.$start->copy()->addHour()->utc()->format('Ymd\THis\Z');
        }

        $lines[] = 'SUMMARY:'.$this->escape($summary);

        if ($description !== '') {
            $lines[] = 'DESCRIPTION:'.$this->escape($description);
        }

        if ($url) {
            $lines[] = 'URL:'.$url;
        }

        $lines[] = 'TRANSP:'.($allDay ? 'TRANSPARENT' : 'OPAQUE');
        $lines[] = 'END:VEVENT';

        return $lines;
    }

    /**
     * Escapa texto segun RFC 5545 (barra, punto y coma, coma y saltos de linea).
     */
    private function escape(string $text): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $text,
        );
    }

    /**
     * Corta las lineas de mas de 75 bytes sin partir caracteres UTF-8 (RFC 5545, seccion 3.1).
     */
    private function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $parts = [];
        $current = '';

        foreach (mb_str_split($line) as $char) {
            $limit = $parts === [] ? 75 : 74;

            if (strlen($current.$char) > $limit) {
                $parts[] = $current;
                $current = '';
            }

            $current .= $char;
        }

        $parts[] = $current;

        return implode("\r\n ", $parts);
    }
}
