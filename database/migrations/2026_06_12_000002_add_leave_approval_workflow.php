<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE leave_requests MODIFY status ENUM('Draft', 'Submitted', 'Supervisor Approved', 'Approved', 'Rejected') NOT NULL DEFAULT 'Draft'");
        }

        Schema::table('leave_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('leave_requests', 'supervisor_reviewed_by')) {
                $table->foreignId('supervisor_reviewed_by')->nullable()->after('status')->index();
            }

            if (! Schema::hasColumn('leave_requests', 'supervisor_reviewed_at')) {
                $table->timestamp('supervisor_reviewed_at')->nullable()->after('supervisor_reviewed_by');
            }

            if (! Schema::hasColumn('leave_requests', 'final_approved_by')) {
                $table->foreignId('final_approved_by')->nullable()->after('approved_at')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $columns = collect(['supervisor_reviewed_by', 'supervisor_reviewed_at', 'final_approved_by'])
                ->filter(fn (string $column) => Schema::hasColumn('leave_requests', $column))
                ->all();

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE leave_requests MODIFY status ENUM('Draft', 'Submitted', 'Approved', 'Rejected') NOT NULL DEFAULT 'Draft'");
        }
    }
};
