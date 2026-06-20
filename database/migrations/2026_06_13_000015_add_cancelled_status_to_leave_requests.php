<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE leave_requests MODIFY status ENUM('Draft', 'Submitted', 'Supervisor Approved', 'Approved', 'Rejected', 'Cancelled') NOT NULL DEFAULT 'Draft'");
    }

    public function down(): void
    {
        DB::table('leave_requests')
            ->where('status', 'Cancelled')
            ->update(['status' => 'Draft']);

        DB::statement("ALTER TABLE leave_requests MODIFY status ENUM('Draft', 'Submitted', 'Supervisor Approved', 'Approved', 'Rejected') NOT NULL DEFAULT 'Draft'");
    }
};
