<?php

namespace Tests\Feature;

use App\Models\BackupRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_command_creates_completed_private_archive(): void
    {
        Storage::fake('local');

        $this
            ->artisan('backup:run', [
                '--type' => 'Manual',
                '--notes' => 'Automated backup test',
                '--skip-storage' => true,
            ])
            ->assertSuccessful();

        $run = BackupRun::query()->firstOrFail();

        $this->assertSame('Manual', $run->backup_type);
        $this->assertSame('Completed', $run->status);
        $this->assertNotNull($run->finished_at);
        $this->assertGreaterThan(0, $run->size_bytes);
        $this->assertStringStartsWith('backups/sarielerp-', $run->storage_location);

        Storage::disk('local')->assertExists($run->storage_location);
    }
}
