<?php
// database/migrations/2026_01_15_000001_create_messages_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('from_id'); // sender user id (student or tutor)
            $table->unsignedBigInteger('to_id');   // receiver user id
            $table->unsignedBigInteger('tutor_id')->nullable(); // tutor profile id for reference
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->enum('status', ['sent', 'delivered', 'read'])->default('sent');
            $table->timestamps();
            
            // Indexes for faster queries
            $table->index(['from_id', 'to_id']);
            $table->index(['to_id', 'is_read']);
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('messages');
    }
};