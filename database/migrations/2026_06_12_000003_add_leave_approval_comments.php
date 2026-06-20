<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('leave_requests', 'supervisor_comment')) {
                $table->text('supervisor_comment')->nullable()->after('supervisor_reviewed_at');
            }

            if (! Schema::hasColumn('leave_requests', 'final_approval_comment')) {
                $table->text('final_approval_comment')->nullable()->after('final_approved_by');
            }

            if (! Schema::hasColumn('leave_requests', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('final_approval_comment');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $columns = collect(['supervisor_comment', 'final_approval_comment', 'rejection_reason'])
                ->filter(fn (string $column) => Schema::hasColumn('leave_requests', $column))
                ->all();

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
