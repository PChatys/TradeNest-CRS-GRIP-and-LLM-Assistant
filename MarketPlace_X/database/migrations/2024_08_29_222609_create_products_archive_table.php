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
        Schema::create('products_archive', function (Blueprint $table) {
            
            $table->id('product_archive_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->string('description', 10000);
            $table->decimal('price', 8, 2);
            $table->string('condition', 50);
            $table->string('category_name', 50);
            $table->string('company_name', 50);
            $table->timestamps();

            //Relationships
            $table->foreign('user_id')->references('user_id')->on('users_archive')->onDelete('cascade');
            
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products_archive');
    }
};
