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
        Schema::create('messages_archive', function (Blueprint $table) {

            $table->id('message_archive_id');
            $table->unsignedBigInteger('message_id')->unique();
            $table->unsignedBigInteger('chat_id');
            $table->unsignedBigInteger('sender_id');
            $table->unsignedBigInteger('reciver_id');
            $table->string('content',255);
            $table->dateTime('date_time_of_send');
            $table->unsignedBigInteger('attachment_id')->nullable();
            $table->dateTime('archive_date');

            //Relationships
            $table->foreign('attachment_id')->references('attachment_id')->on('attachments_archive')->onDelete('cascade');
            $table->foreign('sender_id')->references('user_id')->on('users_archive')->onDelete('cascade');
            $table->foreign('reciver_id')->references('user_id')->on('users_archive')->onDelete('cascade');
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages_archive');
    }
};
