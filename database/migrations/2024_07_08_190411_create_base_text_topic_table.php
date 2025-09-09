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
        Schema::create('base_text_topic', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('base_text_id');
            $table->unsignedBigInteger('topic_id');
            $table->timestamps();
            
            $table->foreign('base_text_id')->references('id')->on('base_texts')->onDelete('cascade');
            $table->foreign('topic_id')->references('id')->on('topics')->onDelete('cascade');
            
            $table->unique(['base_text_id', 'topic_id']);
            $table->index(['base_text_id']);
            $table->index(['topic_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('base_text_topic');
    }
};
