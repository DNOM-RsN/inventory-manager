<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Modify the status enum to support new statuses
        DB::statement("ALTER TABLE tickets MODIFY COLUMN status ENUM('open','in_progress','waiting_client','planned_review','resolved','closed','reopened') NOT NULL DEFAULT 'open'");

        // Modify the priority enum to match new names
        DB::statement("ALTER TABLE tickets MODIFY COLUMN priority ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'low'");

        Schema::table('tickets', function (Blueprint $table) {
            $table->string('vehicle_plate')->nullable()->after('license_plate');
            $table->timestamp('reopened_at')->nullable()->after('updated_at');
            $table->timestamp('resolved_at')->nullable()->after('reopened_at');
            $table->timestamp('closed_at')->nullable()->after('resolved_at');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['vehicle_plate', 'reopened_at', 'resolved_at', 'closed_at']);
        });

        DB::statement("ALTER TABLE tickets MODIFY COLUMN status ENUM('open','pending','in_process','resolved','closed') NOT NULL DEFAULT 'open'");
        DB::statement("ALTER TABLE tickets MODIFY COLUMN priority ENUM('low','medium','high','critical') NOT NULL DEFAULT 'low'");
    }
};
