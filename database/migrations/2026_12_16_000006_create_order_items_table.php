<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');
            $table->string('variant_name')->nullable();
            $table->json('addons')->nullable();
            $table->string('spice_level', 40)->nullable();
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('takeaway_fee_per_unit')->default(0);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('subtotal');
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
