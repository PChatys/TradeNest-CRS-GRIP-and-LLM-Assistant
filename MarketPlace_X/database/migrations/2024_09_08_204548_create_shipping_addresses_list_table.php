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
        Schema::create('shipping_addresses_list', function (Blueprint $table) {

            $table->id('shipping_address_id');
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
            $table->timestamps();

            //Relationships
            $table->foreign('user_id')->references('id')->on('users');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_addresses_list');
    }
};
