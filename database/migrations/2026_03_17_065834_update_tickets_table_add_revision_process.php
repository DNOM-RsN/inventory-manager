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
        // En MySQL, modificar un ENUM es más seguro con un statement directo
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE tickets MODIFY COLUMN status ENUM('open', 'in_progress', 'waiting_client', 'planned_review', 'resolved', 'closed', 'reopened', 'revision_process') NOT NULL DEFAULT 'open'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE tickets MODIFY COLUMN status ENUM('open', 'in_progress', 'waiting_client', 'planned_review', 'resolved', 'closed', 'reopened') NOT NULL DEFAULT 'open'");
    }
};
