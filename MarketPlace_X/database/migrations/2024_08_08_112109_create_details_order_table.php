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
        Schema::create('details_order', function (Blueprint $table) {
            
            $table->string('order_id', 50)->primary();
            $table->unsignedBigInteger('user_id');
            $table->string('name',20);
            $table->string('surname',50);
            $table->string('phone_number', 15)->nullable(); 
            $table->string('street',50); 
            $table->string('house_number',15);
            $table->string('apartment_number',15)->nullable();
            $table->string('city', 50);
            $table->string('zip_code',10);
            $table->string('company_name',50)->nullable(); 
            $table->string('NIP', 20)->nullable();
            $table->decimal('total', 10, 2);
            $table->string('delivery_type', 50);
            $table->string('payment_id',45)->unique();
            $table->string('order_status', 50);

            $table->timestamps();


            //Relationships
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('payment_id')->references('payment_id')->on('payments')->onDelete('cascade');
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('details_order');
    }
};
