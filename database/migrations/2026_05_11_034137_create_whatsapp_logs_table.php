<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_logs', function (Blueprint $row) {
            $row->id();
            $row->string('phone');
            $row->text('message');
            $row->string('status'); // sent, failed, pending
            $row->string('type')->default('test'); // test, reminder, promise, contract, post_sale
            $row->text('error_message')->nullable();
            $row->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_logs');
    }
};
