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
        Schema::create('products', function (Blueprint $table) {

            $table->id('product_id');
            $table->unsignedBigInteger('seller_id');
            $table->string('name');
            $table->string('description',2000);
            $table->decimal('price', 8, 2);
            $table->integer('quantity');
            $table->string('condition',50);
            $table->float('length');
            $table->float('width');
            $table->float('height');
            $table->float('weight');
            $table->unsignedSmallInteger('category_id');
            $table->timestamps();

            //Relationships
            $table->foreign('seller_id')->references('seller_id')->on('sellers')->onDelete('cascade');
            $table->foreign('category_id')->references('category_id')->on('categories')->onDelete('cascade');
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
