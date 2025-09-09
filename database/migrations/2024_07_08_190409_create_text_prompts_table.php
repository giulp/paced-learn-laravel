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
        Schema::create('text_prompts', function (Blueprint $table) {
            $table->id();
            $table->text('question')->nullable();
            $table->text('answer')->nullable();
            $table->string('question_image')->nullable();
            $table->string('answer_image')->nullable();
            $table->integer('repetitions');
            $table->integer('interval');
            $table->float('easyness');
            $table->unsignedBigInteger('base_text_id');
            $table->string('section_range')->nullable(); // Links prompt to specific text sections
            $table->timestamp('created')->nullable();
            $table->timestamp('updated')->nullable();
            $table->timestamp('deleted')->nullable();
            $table->timestamps();
            
            $table->foreign('base_text_id')->references('id')->on('base_texts')->onDelete('cascade');
            $table->index(['base_text_id']);
            $table->index(['repetitions']);
            $table->index(['interval']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('text_prompts');
    }
};
