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
        Schema::create('attachments_archive', function (Blueprint $table) {

            $table->id('attachment_archive_id');
            $table->unsignedBigInteger('attachment_id')->unique();
            $table->string('name', 255);
            $table->string('proper_name', 255);
            $table->string('path', 255);
            $table->dateTime('archive_date',0);
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attachments_archive');
    }
};
