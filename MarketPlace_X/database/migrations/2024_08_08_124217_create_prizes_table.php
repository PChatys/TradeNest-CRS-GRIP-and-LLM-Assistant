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
        Schema::create('prizes', function (Blueprint $table) {

            $table->id('prize_id');
            $table->unsignedBigInteger('seller_id');
            $table->string('name', 50);
            $table->Integer('min_points');
            $table->string('type_discount',50);
            $table->double('discount');
            $table->dateTime('start_date');
            $table->dateTime('end_date');

            //Relationships
            $table->foreign('seller_id')->references('seller_id')->on('sellers')->onDelete('cascade');
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prizes');
    }
};
