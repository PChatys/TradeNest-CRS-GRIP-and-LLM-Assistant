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
        Schema::create('employees', function (Blueprint $table) {

            $table->id('employee_id');
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('name', 20);
            $table->string('surname', 30);
            $table->string('street', 30);
            $table->string('house_number',10 );
            $table->string('apartment_number',15)->nullable();
            $table->string('city',30);
            $table->string('zip_code', 10);
            $table->string('phone_number')->length(15);
            
            //Relationships
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
