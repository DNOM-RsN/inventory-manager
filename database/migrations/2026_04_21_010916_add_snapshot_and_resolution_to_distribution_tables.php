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
        Schema::table('distribution_items', function (Blueprint $table) {
            $table->string('item_name_snapshot')->nullable()->after('itemable_id');
            $table->string('item_model_snapshot')->nullable()->after('item_name_snapshot');
        });

        Schema::table('distribution_returns', function (Blueprint $table) {
            $table->timestamp('resolved_at')->nullable()->after('confirmed_at');
            $table->unsignedBigInteger('resolved_gps_id')->nullable()->after('resolved_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distribution_items', function (Blueprint $table) {
            $table->dropColumn(['item_name_snapshot', 'item_model_snapshot']);
        });

        Schema::table('distribution_returns', function (Blueprint $table) {
            $table->dropColumn(['resolved_at', 'resolved_gps_id']);
        });
    }
};
