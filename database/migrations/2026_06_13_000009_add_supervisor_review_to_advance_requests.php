<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advance_requests', function (Blueprint $table) {
            $table->foreignId('supervisor_reviewed_by')->nullable()->after('requested_by')->constrained('users')->nullOnDelete();
            $table->timestamp('supervisor_reviewed_at')->nullable()->after('submitted_at');
            $table->text('supervisor_comment')->nullable()->after('notes');
            $table->text('finance_comment')->nullable()->after('supervisor_comment');
        });
    }

    public function down(): void
    {
        Schema::table('advance_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supervisor_reviewed_by');
            $table->dropColumn(['supervisor_reviewed_at', 'supervisor_comment', 'finance_comment']);
        });
    }
};
