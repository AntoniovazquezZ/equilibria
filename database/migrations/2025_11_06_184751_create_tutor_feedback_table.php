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
        Schema::create('tutor_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_turn_id')->constrained()->onDelete('cascade');
            $table->string('error_type'); // grammar, vocabulary, pronunciation, fluency
            $table->integer('position_start')->nullable();
            $table->integer('position_end')->nullable();
            $table->text('error_text')->nullable();
            $table->text('correction')->nullable();
            $table->text('suggestion')->nullable();
            $table->text('explanation')->nullable();
            $table->json('examples')->nullable(); // alternative phrases, usage notes
            $table->text('phonetic_hint')->nullable(); // for pronunciation drills
            $table->json('minimal_pairs')->nullable(); // for pronunciation
            $table->decimal('severity', 3, 2)->nullable(); // 0-1 scale
            $table->timestamps();

            $table->index(['tutor_turn_id', 'error_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutor_feedback');
    }
};
