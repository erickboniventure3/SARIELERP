<?php

namespace App\Console\Commands;

use App\Services\Backup\SystemBackupService;
use Illuminate\Console\Command;

class RunSystemBackup extends Command
{
    protected $signature = 'backup:run
        {--type=Scheduled : Backup type label stored in backup history}
        {--notes= : Optional notes stored with the backup run}
        {--skip-storage : Include only the database dump and manifest}';

    protected $description = 'Create a SarielERP database and storage backup archive.';

    public function handle(SystemBackupService $backups): int
    {
        $run = $backups->run(
            type: (string) $this->option('type'),
            notes: $this->option('notes') ? (string) $this->option('notes') : null,
            includeStorage: ! $this->option('skip-storage')
        );

        $this->info("Backup completed: {$run->storage_location}");
        $this->line('Size: '.number_format((int) $run->size_bytes).' bytes');

        return self::SUCCESS;
    }
}
