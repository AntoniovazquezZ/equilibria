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
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('title')->nullable();
            $table->text('content');
            $table->date('entry_date');
            $table->string('mood')->nullable(); // happy, sad, neutral, excited, anxious, grateful, etc.
            $table->json('tags')->nullable(); // Array of tags
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();
            $table->softDeletes();

            // Index for faster queries
            $table->index(['user_id', 'entry_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
