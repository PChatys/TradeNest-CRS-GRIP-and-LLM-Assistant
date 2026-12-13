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
        Schema::create('sellers', function (Blueprint $table) {

            $table->id('seller_id');
            $table->foreignId('user_id')->references('id')->on('users')->unique();
            $table->unsignedInteger('company_id');
            $table->string('name',20);
            $table->string('surname',50);
            $table->string('phone_number')->length(15);

            //Relationships
            $table->foreign('company_id')->references('company_id')->on('company')->onDelete('cascade');
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sellers');
    }
};
