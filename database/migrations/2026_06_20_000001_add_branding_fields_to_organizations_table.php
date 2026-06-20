<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('address')->nullable()->after('phone');
            $table->string('website')->nullable()->after('address');
            $table->string('primary_color', 20)->nullable()->after('website');
            $table->string('secondary_color', 20)->nullable()->after('primary_color');
            $table->text('document_footer_text')->nullable()->after('secondary_color');
            $table->string('logo_path')->nullable()->after('document_footer_text');
            $table->string('document_header_logo_path')->nullable()->after('logo_path');
            $table->string('footer_logo_path')->nullable()->after('document_header_logo_path');
            $table->string('stamp_signature_path')->nullable()->after('footer_logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn([
                'address',
                'website',
                'primary_color',
                'secondary_color',
                'document_footer_text',
                'logo_path',
                'document_header_logo_path',
                'footer_logo_path',
                'stamp_signature_path',
            ]);
        });
    }
};
