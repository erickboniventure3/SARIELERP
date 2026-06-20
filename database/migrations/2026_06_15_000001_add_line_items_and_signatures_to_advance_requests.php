<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advance_requests', function (Blueprint $table) {
            $table->string('requested_by_signature')->nullable()->after('requested_by');
            $table->timestamp('requested_signed_at')->nullable()->after('requested_by_signature');
            $table->string('supervisor_signature')->nullable()->after('supervisor_reviewed_by');
            $table->timestamp('supervisor_signed_at')->nullable()->after('supervisor_signature');
            $table->string('approved_by_signature')->nullable()->after('approved_by');
            $table->timestamp('approved_signed_at')->nullable()->after('approved_by_signature');
        });

        Schema::create('advance_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('advance_request_id')->constrained()->cascadeOnDelete();
            $table->string('project')->nullable();
            $table->string('activity')->nullable();
            $table->string('item_requested');
            $table->unsignedInteger('number_of_days')->nullable();
            $table->string('location')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('rate_amount', 15, 2)->default(0);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'advance_request_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advance_request_items');

        Schema::table('advance_requests', function (Blueprint $table) {
            $table->dropColumn([
                'requested_by_signature',
                'requested_signed_at',
                'supervisor_signature',
                'supervisor_signed_at',
                'approved_by_signature',
                'approved_signed_at',
            ]);
        });
    }
};
