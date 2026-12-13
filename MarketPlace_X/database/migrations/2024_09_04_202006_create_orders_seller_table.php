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
        Schema::create('orders_seller', function (Blueprint $table) {

            $table->id('order_seller_id');
            $table->string('order_id',50);
            $table->unsignedInteger('seller_id');
            $table->decimal('total', 10, 2);
            $table->string('status_order', 50);
            $table->timestamps();


            //Relationships

            $table->foreign('order_id')->references('order_id')->on('details_order')->onDelete('cascade');
            $table->foreign('seller_id')->references('seller_id')->on('sellers')->onDelete('cascade');
            
        });

        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders_seller');
    }
};
