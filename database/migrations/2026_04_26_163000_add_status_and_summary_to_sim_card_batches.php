<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sim_card_batches', function (Blueprint $table) {
            $table->string('status')->default('completed')->after('received_at'); // pending, processing, completed, failed
            $table->json('summary')->nullable()->after('status');
            $table->mediumText('raw_data')->nullable()->after('summary');
        });
    }

    public function down(): void
    {
        Schema::table('sim_card_batches', function (Blueprint $table) {
            $table->dropColumn(['status', 'summary']);
        });
    }
};
