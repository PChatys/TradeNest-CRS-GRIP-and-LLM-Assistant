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
        Schema::create('prizes_used', function (Blueprint $table) {
            
            $table->id('prize_used_id');
            $table->unsignedBigInteger('client_id');
            $table->dateTime('used_date');
            $table->unsignedBigInteger('prize_id');

            //Relationships
            $table->foreign('client_id')->references('client_id')->on('clients')->onDelete('cascade');
            $table->foreign('prize_id')->references('prize_id')->on('prizes')->onDelete('cascade');
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prizes_used');
    }
};
