<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->enum('status', ['open', 'in_progress', 'waiting_client', 'planned_review', 'resolved', 'closed', 'reopened'])->default('open')->change();
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('low')->change();

            $table->string('vehicle_plate')->nullable()->after('license_plate');
            $table->timestamp('reopened_at')->nullable()->after('updated_at');
            $table->timestamp('resolved_at')->nullable()->after('reopened_at');
            $table->timestamp('closed_at')->nullable()->after('resolved_at');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->enum('status', ['open', 'pending', 'in_process', 'resolved', 'closed'])->default('open')->change();
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('low')->change();
            $table->dropColumn(['vehicle_plate', 'reopened_at', 'resolved_at', 'closed_at']);
        });
    }
};
