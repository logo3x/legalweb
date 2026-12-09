<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use ZipArchive;

/**
 * Respaldo diario de la base de datos sin consola (hosting compartido): genera el SQL desde PHP,
 * lo guarda cifrado (ZIP AES-256 con la clave BACKUP_PASSWORD) en storage/app/private/backups
 * y conserva los ultimos dias.
 */
class DatabaseBackup
{
    /**
     * Filas por sentencia INSERT.
     */
    private const ROWS_PER_INSERT = 200;

    public function directory(): string
    {
        return (string) config('backup.path');
    }

    public function hasPassword(): bool
    {
        return strlen((string) config('backup.password')) >= 12;
    }

    /**
     * Respaldo de hoy, si ya existe.
     */
    public function todaysBackup(): ?string
    {
        $files = File::glob($this->directory().'/legalweb-'.now()->format('Y-m-d').'_*.zip') ?: [];

        return $files[0] ?? null;
    }

    /**
     * Genera el respaldo y devuelve la ruta del ZIP cifrado.
     */
    public function create(): string
    {
        if (! $this->hasPassword()) {
            throw new RuntimeException('Falta BACKUP_PASSWORD (minimo 12 caracteres) en el .env.');
        }

        File::ensureDirectoryExists($this->directory(), 0750);
        $this->protectDirectory();

        $stamp = now()->format('Y-m-d_Hi');
        $sqlPath = $this->directory()."/legalweb-{$stamp}.sql";
        $zipPath = $this->directory()."/legalweb-{$stamp}.zip";

        try {
            $this->dumpTo($sqlPath);

            $zip = new ZipArchive;

            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo ZIP del respaldo.');
            }

            $entry = basename($sqlPath);
            $zip->addFile($sqlPath, $entry);
            $zip->setEncryptionName($entry, ZipArchive::EM_AES_256, (string) config('backup.password'));
            $zip->close();
        } finally {
            File::delete($sqlPath);
        }

        $this->prune();

        return $zipPath;
    }

    /**
     * Conserva solo los respaldos mas recientes.
     */
    public function prune(): void
    {
        $keep = max(1, (int) config('backup.keep_days'));
        $files = collect(File::glob($this->directory().'/legalweb-*.zip') ?: [])->sort()->values();

        $files->slice(0, max(0, $files->count() - $keep))->each(fn (string $file) => File::delete($file));
    }

    private function dumpTo(string $path): void
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('No se pudo escribir el respaldo.');
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        fwrite($handle, '-- Respaldo de LegalWeb ('.config('app.url').') '.now()->toDateTimeString()."\n");
        fwrite($handle, "-- Motor: {$driver}. Restaurar en phpMyAdmin > Importar.\n\n");

        if ($driver === 'mysql' || $driver === 'mariadb') {
            fwrite($handle, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        }

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            fwrite($handle, $this->createStatement($table, $driver)."\n\n");

            $columns = null;
            $rows = [];

            foreach (DB::table($table)->cursor() as $row) {
                $row = (array) $row;
                $columns ??= '('.implode(', ', array_map(fn (string $c): string => $this->quoteIdentifier($c, $driver), array_keys($row))).')';
                $rows[] = '('.implode(', ', array_map(fn ($value): string => $this->quoteValue($value, $pdo), $row)).')';

                if (count($rows) >= self::ROWS_PER_INSERT) {
                    fwrite($handle, 'INSERT INTO '.$this->quoteIdentifier($table, $driver)." {$columns} VALUES\n".implode(",\n", $rows).";\n");
                    $rows = [];
                }
            }

            if ($rows !== []) {
                fwrite($handle, 'INSERT INTO '.$this->quoteIdentifier($table, $driver)." {$columns} VALUES\n".implode(",\n", $rows).";\n");
            }

            fwrite($handle, "\n");
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        }

        fclose($handle);
    }

    private function createStatement(string $table, string $driver): string
    {
        if ($driver === 'sqlite') {
            $sql = DB::selectOne('SELECT sql FROM sqlite_master WHERE type = ? AND name = ?', ['table', $table])?->sql;

            return 'DROP TABLE IF EXISTS "'.$table."\";\n".$sql.';';
        }

        $create = (array) DB::selectOne('SHOW CREATE TABLE '.$this->quoteIdentifier($table, $driver));

        return 'DROP TABLE IF EXISTS '.$this->quoteIdentifier($table, $driver).";\n".array_values($create)[1].';';
    }

    private function quoteIdentifier(string $name, string $driver): string
    {
        return $driver === 'sqlite' ? '"'.str_replace('"', '""', $name).'"' : '`'.str_replace('`', '``', $name).'`';
    }

    private function quoteValue(mixed $value, \PDO $pdo): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_bool($value) => $value ? '1' : '0',
            is_int($value), is_float($value) => (string) $value,
            default => $pdo->quote((string) $value),
        };
    }

    /**
     * Por si el hosting sirviera storage: Apache no entrega los archivos de esta carpeta.
     */
    private function protectDirectory(): void
    {
        $htaccess = $this->directory().'/.htaccess';

        if (! File::exists($htaccess)) {
            File::put($htaccess, "Require all denied\nDeny from all\n");
        }
    }
}
