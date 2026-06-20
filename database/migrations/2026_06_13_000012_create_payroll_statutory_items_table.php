<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_statutory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['Allowance', 'Deduction', 'Employer Contribution'])->default('Deduction');
            $table->enum('calculation_type', ['Fixed Amount', 'Percent of Basic', 'Percent of Gross'])->default('Fixed Amount');
            $table->decimal('amount', 14, 2)->nullable();
            $table->decimal('rate', 8, 4)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'name']);
        });

        Schema::table('payroll_items', function (Blueprint $table) {
            $table->decimal('total_employer_contributions', 14, 2)->default(0)->after('total_deductions');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropColumn('total_employer_contributions');
        });

        Schema::dropIfExists('payroll_statutory_items');
    }
};
