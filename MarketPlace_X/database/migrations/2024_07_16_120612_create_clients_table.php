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
        Schema::create('clients', function (Blueprint $table) {

            $table->id('client_id');
            $table->unsignedBigInteger('user_id')->unique(); 
            $table->string('name',20);
            $table->string('surname',50);
            $table->string('street',50)->nullable(); 
            $table->string('house_number',15)->nullable(); 
            $table->string('apartment_number',15)->nullable(); 
            $table->char('city', 50)->nullable(); 
            $table->string('zip_code',10)->nullable(); 
            $table->integer('company_id')->nullable()->unique(); 
            $table->string('phone_number', 15)->nullable(); 

            // Relationships
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
