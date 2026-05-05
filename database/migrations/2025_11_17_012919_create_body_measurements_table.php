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
        Schema::create('body_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('measurement_date');
            $table->decimal('weight', 5, 2); // peso en kg
            $table->decimal('biceps', 5, 2)->nullable(); // circunferencia bíceps en cm
            $table->decimal('forearm', 5, 2)->nullable(); // circunferencia antebrazo en cm
            $table->decimal('chest', 5, 2)->nullable(); // circunferencia pecho en cm
            $table->decimal('waist', 5, 2)->nullable(); // circunferencia cintura en cm
            $table->decimal('thigh', 5, 2)->nullable(); // circunferencia muslo en cm
            $table->decimal('calf', 5, 2)->nullable(); // circunferencia pantorrilla en cm
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('body_measurements');
    }
};
