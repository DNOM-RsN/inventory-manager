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
        Schema::table('ticket_device_replacements', function (Blueprint $table) {
            $table->string('old_iccid_visible_photo')->nullable()->after('new_imei_visible_photo');
            $table->string('new_iccid_visible_photo')->nullable()->after('old_iccid_visible_photo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ticket_device_replacements', function (Blueprint $table) {
            $table->dropColumn(['old_iccid_visible_photo', 'new_iccid_visible_photo']);
        });
    }
};
