<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advance_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->json('categories')->nullable();
            $table->decimal('maximum_amount', 15, 2)->nullable();
            $table->unsignedInteger('default_retirement_days')->default(14);
            $table->boolean('require_project')->default(false);
            $table->boolean('block_when_overdue')->default(true);
            $table->boolean('require_evidence_for_retirement')->default(true);
            $table->timestamps();

            $table->unique('organization_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advance_policies');
    }
};
