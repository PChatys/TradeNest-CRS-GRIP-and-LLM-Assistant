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
        Schema::create('contact_archive', function (Blueprint $table) {

            $table->id('contact_id');
            $table->unsignedBigInteger('user_id');
            $table->string('name_surname' , 70);
            $table->string('phone_number', 15)-> nullable();
            $table->string('street', 50);
            $table->string('house_number', 15);
            $table->string('apartment_number', 15)-> nullable();
            $table->string('city', 50);
            $table->string('zip_code', 10);
            $table->string('name_company', 50)-> nullable();
            $table->timestamps();

            //Relationship
            $table->foreign('user_id')->references('user_id')->on('users_archive')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_archive');
    }
};
