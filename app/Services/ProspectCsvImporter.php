<?php

namespace App\Services;

use App\Models\Prospect;
use Illuminate\Support\Str;

/**
 * Carga prospectos desde un CSV (por ejemplo, la lista de colegios de abogados y
 * consultorios juridicos). No duplica: si ya existe el mismo correo o la misma
 * institucion, la fila se omite.
 */
class ProspectCsvImporter
{
    /**
     * Tipos que se aceptan en el CSV (ademas de las claves de Prospect::TYPES).
     *
     * @var array<string, string>
     */
    private const TYPE_ALIASES = [
        'colegio_abogados' => 'colegio',
        'asociacion' => 'colegio',
        'facultad_derecho' => 'universidad',
        'consultorio_juridico' => 'consultorio',
    ];

    /**
     * Codigo de descuento de alianzas que se propone segun el tipo.
     *
     * @var array<string, string>
     */
    private const ALLY_CODES = [
        'colegio' => 'ALIADO-COLEGIO',
        'universidad' => 'ALIADO-POSGRADO',
        'consultorio' => 'ALIADO-CONSULTORIO',
    ];

    /**
     * @return array{created: int, skipped: int, errors: list<string>}
     */
    public function import(string $path): array
    {
        $result = ['created' => 0, 'skipped' => 0, 'errors' => []];
        $handle = fopen($path, 'r');

        if ($handle === false) {
            $result['errors'][] = 'No se pudo leer el archivo.';

            return $result;
        }

        $firstLine = (string) fgets($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $header = array_map(
            fn (string $column): string => Str::of($column)->replace("\u{FEFF}", '')->trim()->lower()->toString(),
            str_getcsv($firstLine, $delimiter, '"', '')
        );

        if (! in_array('nombre', $header, true) && ! in_array('name', $header, true)) {
            fclose($handle);
            $result['errors'][] = 'El archivo debe tener una columna «nombre».';

            return $result;
        }

        $line = 1;

        while (($values = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $line++;

            if ($values === [null] || count(array_filter($values, fn ($value): bool => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $row = array_combine($header, array_pad(array_slice($values, 0, count($header)), count($header), ''));
            $attributes = $this->attributesFor(array_map(fn ($value): string => trim((string) $value), $row));

            if ($attributes === null) {
                $result['errors'][] = "Fila {$line}: falta el nombre.";

                continue;
            }

            if ($this->alreadyExists($attributes)) {
                $result['skipped']++;

                continue;
            }

            Prospect::create($attributes);
            $result['created']++;
        }

        fclose($handle);

        return $result;
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, mixed>|null
     */
    private function attributesFor(array $row): ?array
    {
        $institution = $row['nombre'] ?? $row['organization'] ?? $row['organizacion'] ?? '';
        $contact = $row['persona_cargo'] ?? $row['name'] ?? '';
        $name = $contact !== '' ? $contact : $institution;

        if ($name === '') {
            return null;
        }

        $rawType = Str::lower($row['tipo'] ?? $row['type'] ?? '');
        $type = self::TYPE_ALIASES[$rawType] ?? (array_key_exists($rawType, Prospect::TYPES) ? $rawType : 'otro');

        $email = Str::lower($row['email'] ?? $row['correo'] ?? '');
        $email = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
        $linkedin = $row['linkedin_url'] ?? '';
        $website = $row['sitio_web'] ?? $row['profile_url'] ?? '';

        $notes = collect([
            $row['nota'] ?? $row['notes'] ?? '',
            ($row['fuente'] ?? '') !== '' ? 'Fuente: '.$row['fuente'] : '',
            $linkedin !== '' && $website !== '' ? 'Sitio web: '.$website : '',
        ])->filter()->implode("\n");

        return [
            'name' => Str::limit($name, 250, ''),
            'type' => $type,
            'organization' => $institution !== '' && $institution !== $name ? Str::limit($institution, 250, '') : null,
            'city' => Str::limit($row['ciudad'] ?? $row['city'] ?? '', 80, '') ?: null,
            'specialty' => Str::limit($row['especialidad'] ?? $row['specialty'] ?? '', 120, '') ?: null,
            'channel' => $email ? 'correo' : ($linkedin !== '' ? 'linkedin' : 'presencial'),
            'profile_url' => Str::limit($linkedin !== '' ? $linkedin : $website, 500, '') ?: null,
            'email' => $email,
            'phone' => Str::limit($row['telefono'] ?? $row['phone'] ?? '', 40, '') ?: null,
            'status' => 'por_contactar',
            'notes' => $notes !== '' ? $notes : null,
            'discount_code' => self::ALLY_CODES[$type] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function alreadyExists(array $attributes): bool
    {
        $institution = $attributes['organization'] ?? $attributes['name'];

        return Prospect::query()
            ->where(function ($query) use ($attributes, $institution): void {
                if ($attributes['email']) {
                    $query->orWhere('email', $attributes['email']);
                }

                $query->orWhere('organization', $institution)
                    ->orWhere(fn ($inner) => $inner->whereNull('organization')->where('name', $institution));
            })
            ->exists();
    }
}
