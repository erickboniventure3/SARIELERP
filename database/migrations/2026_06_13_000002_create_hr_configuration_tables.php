<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->index();
            $table->string('name');
            $table->date('holiday_date');
            $table->boolean('is_recurring')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'holiday_date', 'name']);
        });

        Schema::create('salary_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->index();
            $table->string('code');
            $table->string('name');
            $table->decimal('minimum_salary', 14, 2)->default(0);
            $table->decimal('maximum_salary', 14, 2)->default(0);
            $table->string('currency', 3)->default('TZS');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_grades');
        Schema::dropIfExists('company_holidays');
    }
};
