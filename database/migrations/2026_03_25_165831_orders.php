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
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shift_id')->constrained('shifts')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('table_id')->nullable()->constrained('tables')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignUuid('promo_id')->nullable()->constrained('promos')->cascadeOnUpdate()->nullOnDelete();
            $table->enum('status', ['pending', 'paid', 'checkout', 'cancelled'])->default('pending');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('total');
            $table->string('payment_method', 50)->nullable();
            $table->string('midtrans_snap_token', 255)->nullable();
            $table->string('midtrans_transaction_id', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
