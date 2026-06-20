<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('advance_retirement_items')) {
            return;
        }

        Schema::create('advance_retirement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('advance_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('advance_request_document_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_description');
            $table->string('project')->nullable();
            $table->string('activity')->nullable();
            $table->decimal('amount', 15, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'advance_request_id'], 'adv_ret_items_org_req_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advance_retirement_items');
    }
};
