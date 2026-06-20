<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('request_number');
            $table->string('purpose');
            $table->string('project')->nullable();
            $table->decimal('amount_requested', 15, 2);
            $table->decimal('amount_approved', 15, 2)->default(0);
            $table->decimal('amount_retired', 15, 2)->default(0);
            $table->string('currency', 3)->default('TZS');
            $table->date('requested_date');
            $table->date('needed_by')->nullable();
            $table->date('retirement_due_date')->nullable();
            $table->string('status')->default('Draft');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('retired_at')->nullable();
            $table->text('notes')->nullable();
            $table->text('retirement_notes')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'request_number']);
            $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advance_requests');
    }
};
