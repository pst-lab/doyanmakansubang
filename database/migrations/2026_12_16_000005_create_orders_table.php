<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 30)->unique();
            $table->string('customer_name');
            $table->string('customer_phone', 30)->nullable();
            $table->string('order_type', 20)->default('dine_in'); // dine_in | take_away
            $table->string('table_number', 10)->nullable();
            $table->string('source', 20)->default('customer_web'); // customer_web | kasir_pos
            $table->string('status', 20)->default('pending'); // pending | diproses | siap | selesai | dibatalkan
            $table->string('payment_method', 20)->default('tunai'); // tunai | qris | transfer
            $table->string('payment_status', 20)->default('unpaid'); // unpaid | paid
            $table->unsignedInteger('cash_received')->nullable();
            $table->unsignedInteger('change_amount')->nullable();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('takeaway_fee')->default(0);
            $table->unsignedInteger('total_amount');
            $table->text('notes')->nullable();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['payment_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
