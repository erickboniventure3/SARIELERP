<?php

namespace App\Services\Backup;

use App\Models\BackupRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Throwable;
use ZipArchive;

class SystemBackupService
{
    public function run(string $type = 'Manual', ?string $notes = null, bool $includeStorage = true): BackupRun
    {
        $startedAt = now();
        $disk = config('backup.disk', 'local');
        $backupPath = trim((string) config('backup.path', 'backups'), '/');
        $fileName = 'sarielerp-'.$startedAt->format('Ymd-His').'-'.strtolower($type).'.zip';
        $relativePath = $backupPath.'/'.$fileName;
        $absolutePath = Storage::disk($disk)->path($relativePath);

        if (! is_dir(dirname($absolutePath))) {
            mkdir(dirname($absolutePath), 0755, true);
        }

        $run = BackupRun::create([
            'backup_type' => $type,
            'status' => 'Running',
            'storage_location' => $relativePath,
            'size_bytes' => 0,
            'started_at' => $startedAt,
            'notes' => $notes,
        ]);

        try {
            $this->createZip($absolutePath, $run, $includeStorage);

            clearstatcache(true, $absolutePath);

            $run->update([
                'status' => 'Completed',
                'size_bytes' => file_exists($absolutePath) ? filesize($absolutePath) : 0,
                'finished_at' => now(),
            ]);

            $this->pruneOldBackups($disk);
        } catch (Throwable $exception) {
            if (file_exists($absolutePath)) {
                unlink($absolutePath);
            }

            $run->update([
                'status' => 'Failed',
                'finished_at' => now(),
                'notes' => trim(($notes ? $notes.PHP_EOL : '').'Failure: '.$exception->getMessage()),
            ]);

            throw $exception;
        }

        return $run->fresh();
    }

    private function createZip(string $absolutePath, BackupRun $run, bool $includeStorage): void
    {
        $zip = new ZipArchive();

        if ($zip->open($absolutePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to create backup archive.');
        }

        $databaseDump = $this->databaseDump();
        $zip->addFromString('database/database.sql', $databaseDump);
        $zip->addFromString('manifest.json', json_encode($this->manifest($run), JSON_PRETTY_PRINT));

        if ($includeStorage) {
            if (config('backup.include_private_storage', true)) {
                $this->addDirectory($zip, storage_path('app/private'), 'storage/private', [
                    realpath(Storage::disk(config('backup.disk', 'local'))->path(config('backup.path', 'backups'))),
                ]);
            }

            if (config('backup.include_public_storage', true)) {
                $this->addDirectory($zip, storage_path('app/public'), 'storage/public');
            }
        }

        $zip->close();
    }

    private function databaseDump(): string
    {
        return match (DB::connection()->getDriverName()) {
            'mysql' => $this->mysqlDump(),
            'sqlite' => $this->sqliteDump(),
            default => throw new \RuntimeException('Unsupported backup database driver: '.DB::connection()->getDriverName()),
        };
    }

    private function mysqlDump(): string
    {
        $pdo = DB::connection()->getPdo();
        $database = DB::connection()->getDatabaseName();
        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM);
        $sql = $this->dumpHeader('mysql', $database);
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $tableRow) {
            $table = (string) $tableRow[0];
            $quotedTable = $this->quoteIdentifier($table);
            $createRow = $pdo->query('SHOW CREATE TABLE '.$quotedTable)->fetch(\PDO::FETCH_ASSOC);
            $createSql = array_values($createRow)[1] ?? null;

            if (! $createSql) {
                continue;
            }

            $sql .= "DROP TABLE IF EXISTS {$quotedTable};\n{$createSql};\n\n";
            $sql .= $this->tableRowsDump($pdo, $table, $quotedTable);
        }

        return $sql."SET FOREIGN_KEY_CHECKS=1;\n";
    }

    private function sqliteDump(): string
    {
        $pdo = DB::connection()->getPdo();
        $database = DB::connection()->getDatabaseName();
        $tables = $pdo
            ->query("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
            ->fetchAll(\PDO::FETCH_ASSOC);
        $sql = $this->dumpHeader('sqlite', $database);
        $sql .= "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n\n";

        foreach ($tables as $tableRow) {
            $table = (string) $tableRow['name'];
            $createSql = (string) $tableRow['sql'];
            $quotedTable = $this->quoteIdentifier($table);

            if ($createSql === '') {
                continue;
            }

            $sql .= "DROP TABLE IF EXISTS {$quotedTable};\n{$createSql};\n\n";
            $sql .= $this->tableRowsDump($pdo, $table, $quotedTable);
        }

        return $sql."COMMIT;\nPRAGMA foreign_keys=ON;\n";
    }

    private function tableRowsDump(\PDO $pdo, string $table, string $quotedTable): string
    {
        $statement = $pdo->query('SELECT * FROM '.$quotedTable);
        $rowsSql = '';

        while ($row = $statement->fetch(\PDO::FETCH_ASSOC)) {
            $columns = array_map(fn (string $column) => $this->quoteIdentifier($column), array_keys($row));
            $values = array_map(fn ($value) => $this->quoteValue($pdo, $value), array_values($row));
            $rowsSql .= 'INSERT INTO '.$quotedTable.' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).");\n";
        }

        return $rowsSql === '' ? "-- No rows for {$table}.\n\n" : $rowsSql."\n";
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }

    private function quoteValue(\PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return $pdo->quote((string) $value);
    }

    private function dumpHeader(string $driver, string $database): string
    {
        return "-- SarielERP backup\n"
            .'-- Driver: '.$driver."\n"
            .'-- Database: '.$database."\n"
            .'-- Generated at: '.now()->toIso8601String()."\n\n";
    }

    private function manifest(BackupRun $run): array
    {
        return [
            'application' => config('app.name'),
            'environment' => app()->environment(),
            'backup_run_id' => $run->id,
            'backup_type' => $run->backup_type,
            'started_at' => $run->started_at?->toIso8601String(),
            'database_connection' => DB::connection()->getName(),
            'database_driver' => DB::connection()->getDriverName(),
            'includes' => [
                'database' => true,
                'private_storage' => (bool) config('backup.include_private_storage', true),
                'public_storage' => (bool) config('backup.include_public_storage', true),
            ],
        ];
    }

    private function addDirectory(ZipArchive $zip, string $absoluteDirectory, string $zipPrefix, array $excludedDirectories = []): void
    {
        if (! is_dir($absoluteDirectory)) {
            return;
        }

        $root = realpath($absoluteDirectory);

        if (! $root) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $file) {
            /** @var SplFileInfo $file */
            $path = $file->getRealPath();

            if (! $path || ! $file->isFile() || $this->isExcluded($path, $excludedDirectories)) {
                continue;
            }

            $relativePath = ltrim(str_replace($root, '', $path), DIRECTORY_SEPARATOR);
            $zip->addFile($path, $zipPrefix.'/'.str_replace(DIRECTORY_SEPARATOR, '/', $relativePath));
        }
    }

    private function isExcluded(string $path, array $excludedDirectories): bool
    {
        foreach ($excludedDirectories as $directory) {
            if ($directory && str_starts_with($path, $directory)) {
                return true;
            }
        }

        return false;
    }

    private function pruneOldBackups(string $disk): void
    {
        $retentionDays = (int) config('backup.retention_days', 14);

        if ($retentionDays < 1) {
            return;
        }

        BackupRun::query()
            ->where('status', 'Completed')
            ->whereNotNull('storage_location')
            ->where('finished_at', '<', now()->subDays($retentionDays))
            ->get()
            ->each(function (BackupRun $run) use ($disk): void {
                if ($run->storage_location && Storage::disk($disk)->exists($run->storage_location)) {
                    Storage::disk($disk)->delete($run->storage_location);
                }

                $run->update(['status' => 'Pruned']);
            });
    }
}
