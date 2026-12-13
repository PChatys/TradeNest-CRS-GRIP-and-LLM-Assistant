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
        Schema::create('shipping_address_archive', function (Blueprint $table) {

            $table->id('address_id');
            $table->string('name',20);
            $table->string('surname',50);
            $table->string('phone_number', 15)->nullable();
            $table->string('street',50);
            $table->string('house_number',15);
            $table->string('apartment_number',15)->nullable(); 
            $table->string('city', 50);
            $table->string('zip_code',10); 
            $table->string('name_company',50)->nullable(); 

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_address_archive');
    }
};
