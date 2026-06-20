<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_donors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('portfolio')->nullable();
            $table->decimal('commitment', 15, 2)->default(0);
            $table->string('status')->default('Active');
            $table->timestamps();

            $table->unique(['organization_id', 'name']);
            $table->index(['organization_id', 'status']);
        });

        Schema::create('project_budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('line');
            $table->decimal('budget', 15, 2)->default(0);
            $table->decimal('committed', 15, 2)->default(0);
            $table->decimal('spent', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'project_id', 'line']);
            $table->index(['organization_id', 'project_id']);
        });

        Schema::create('project_work_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('period');
            $table->string('milestone');
            $table->string('owner')->nullable();
            $table->string('status')->default('Planned');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'project_id', 'period', 'milestone'], 'proj_work_plan_unique');
            $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_work_plans');
        Schema::dropIfExists('project_budget_lines');
        Schema::dropIfExists('project_donors');
    }
};
