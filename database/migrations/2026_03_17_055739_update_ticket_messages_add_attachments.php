<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_messages', function (Blueprint $table) {
            $table->json('attachment_paths')->nullable()->after('message');
            $table->json('attachment_descriptions')->nullable()->after('attachment_paths');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_messages', function (Blueprint $table) {
            $table->dropColumn(['attachment_paths', 'attachment_descriptions']);
        });
    }
};
