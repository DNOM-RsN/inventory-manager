<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_models', function (Blueprint $table) {
            $table->decimal('sale_price', 10, 2)->nullable()->after('specifications')->comment('Precio de venta sugerido al cliente');
            $table->decimal('cost_price', 10, 2)->nullable()->after('sale_price')->comment('Costo de adquisición del equipo');
            $table->string('image_path')->nullable()->after('cost_price')->comment('Imagen del equipo para catálogo');
            $table->text('description')->nullable()->after('image_path')->comment('Descripción comercial para catálogo');
            $table->boolean('is_featured')->default(false)->after('description')->comment('Destacar en catálogo de ventas');
        });
    }

    public function down(): void
    {
        Schema::table('equipment_models', function (Blueprint $table) {
            $table->dropColumn(['sale_price', 'cost_price', 'image_path', 'description', 'is_featured']);
        });
    }
};
