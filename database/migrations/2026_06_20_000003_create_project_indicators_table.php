<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('target', 15, 2)->default(0);
            $table->decimal('actual', 15, 2)->default(0);
            $table->string('unit', 100)->nullable();
            $table->string('status')->default('On Track');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->unique(['organization_id', 'project_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_indicators');
    }
};
