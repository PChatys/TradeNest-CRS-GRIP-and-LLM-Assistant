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
        Schema::create('basket', function (Blueprint $table) {

            $table->id('basket_id');
            $table->uuid('session_id')-> unique();
            $table->dateTime('end_date_basket',0);
            $table->timestamps();

            //Relationships
            $table->foreign('session_id')->references('session_id')->on('shopping_sessions')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('basket');
    }
};
