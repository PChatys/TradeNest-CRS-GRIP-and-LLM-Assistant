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
        Schema::create('orders_archive', function (Blueprint $table) {

            $table->id('order_archive_id');
            $table->string('order_id', 50)->unique();
            $table->unsignedBigInteger('address_id');
            $table->string('payment_id',45)->unique();
            $table->decimal('total', 10, 2);
            $table->string('status', 40);
            $table->dateTime('archive_date');

            //Relationships
            $table->foreign('payment_id')->references('payment_id')->on('payments')->onDelete('cascade');
            $table->foreign('address_id')->references('address_id')->on('shipping_address_archive')->onDelete('cascade');
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders_archive');
    }
};
