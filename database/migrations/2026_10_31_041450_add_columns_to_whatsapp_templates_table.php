<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('whatsapp_templates', function (Blueprint $table) {
            $table->string('title')->after('id');
            $table->string('category')->default('general')->after('title'); // payment_reminder, contract, welcome, general, marketing
            $table->text('content')->after('category'); // Soporta Spintax {opcion1|opcion2} y variables {cliente}, {monto}, etc.
            $table->json('variables')->nullable()->after('content');
            $table->unsignedInteger('usage_count')->default(0)->after('variables');
            $table->boolean('is_active')->default(true)->after('usage_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_templates', function (Blueprint $table) {
            $table->dropColumn([
                'title',
                'category',
                'content',
                'variables',
                'usage_count',
                'is_active',
            ]);
        });
    }
};
