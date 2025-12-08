<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('order_id')->primary(); // Kunci utama UUID

            // Kunci Asing
            $table->unsignedBigInteger('customer_id')->nullable(); 
            $table->foreign('customer_id')->references('customer_id')->on('customers')->onDelete('set null');

            $table->unsignedBigInteger('restaurant_id')->nullable();
            $table->foreign('restaurant_id')->references('restaurant_id')->on('restaurants')->onDelete('set null');
            
            // Kolom Data Pesanan
            $table->string('order_type')->comment('Dine-In, Takeaway, Delivery');
            $table->date('order_date')->default(now());
            $table->decimal('total_amount', 10, 2);
            $table->decimal('loyalty_discount', 10, 2)->default(0);
            $table->string('status')->default('pending')->comment('pending, processing, completed, cancelled');
            $table->text('notes')->nullable();

            // Kolom Opsional (misalnya, untuk Dine-In)
            $table->integer('table_number')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};