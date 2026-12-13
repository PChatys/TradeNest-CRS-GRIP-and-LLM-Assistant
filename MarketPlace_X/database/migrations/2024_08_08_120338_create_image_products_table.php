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
        Schema::create('image_products', function (Blueprint $table) {
            
            $table->id('image_product_id');
            $table->unsignedBigInteger('product_id');
            $table->string('image_name',255);
            $table->string('path',255);
            $table->string('image_proper_name',255);

            //Relationships
            $table->foreign('product_id')->references('product_id')->on('products')->onDelete('cascade');
            
            
            

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('image_products');
    }
};
