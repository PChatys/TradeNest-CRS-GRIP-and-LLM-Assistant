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
        Schema::create('image_products_archive', function (Blueprint $table) {
            
            $table->id('image_product_id');
            $table->unsignedBigInteger('product_archive_id');
            $table->string('image_proper_name', 255);
            $table->date('created_at');

            //Relationships
            $table->foreign('product_archive_id')->references('product_archive_id')->on('products_archive')->onDelete('cascade');
            $table->foreign('image_proper_name')->references('image_proper_name')->on('images_archive')->onDelete('cascade');
            
        
        });


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('image_products_archive');
    }
};
