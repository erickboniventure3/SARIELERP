<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_modules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('organization_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->index();
            $table->foreignId('platform_module_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['Active', 'Trial', 'Suspended', 'Inactive'])->default('Inactive');
            $table->date('activated_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('source_plan')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'platform_module_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_modules');
        Schema::dropIfExists('platform_modules');
    }
};
