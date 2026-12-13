<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePackagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id('package_id');
            $table->float('length'); 
            $table->float('width');  
            $table->float('height'); 
            $table->float('volume'); 
            $table->float('weight');
            $table->string('company'); 
            $table->decimal('price', 10, 2); 
            $table->string('package_type'); // Type of package (e.g., standard, oversized)
            $table->string('size_category')->nullable(); // Size category (e.g., A, B, C) 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('packages');
    }
}
