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
        Schema::create('company', function (Blueprint $table) {

            $table->id('company_id');
            $table->string('name', 50);
            $table->string('street', 50);
            $table->string('house_number',15);
            $table->string('local_number',15)->nullable();
            $table->string('city', 50);
            $table->string('zip_code',10);
            $table->string('NIP', 20)->unique();
                 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company');
    }
};
