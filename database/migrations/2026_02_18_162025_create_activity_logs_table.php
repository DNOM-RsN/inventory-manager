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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('action'); // e.g. login, create, update, delete
            $table->string('module')->nullable(); // e.g. Users, Inventory, GPS
            $table->text('description')->nullable(); // e.g. "User X updated Profile Y"
            $table->string('subject_type')->nullable(); // polymorphic relation
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('properties')->nullable(); // detailed changes (old => new)
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
