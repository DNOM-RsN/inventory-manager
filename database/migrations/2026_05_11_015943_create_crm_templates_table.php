<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_templates', function (Blueprint $row) {
            $row->id();
            $row->string('category'); // payment_reminder, promise_followup, contract_renewal, post_sale
            $row->text('message');
            $row->integer('usage_count')->default(0);
            $row->timestamp('last_used_at')->nullable();
            $row->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_templates');
    }
};
