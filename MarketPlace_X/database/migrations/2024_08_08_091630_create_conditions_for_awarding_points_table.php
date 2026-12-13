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
        Schema::create('conditions_for_awarding_points', function (Blueprint $table) {

            $table->id();
            $table->integer('seller_id');
            $table->double('amount_divisor');
            $table->integer('points');
            $table->date('start_date');
            $table->date('end_date');
            
            //Relationships
            $table->foreign('seller_id')->references('seller_id')->on('sellers')->onDelete('cascade');  
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conditions_for_awarding_points');
    }
};
