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
        Schema::table('tts_generations', function (Blueprint $table) {
            $table->decimal('speed', 3, 2)->default(1.0)->after('format'); // 0.25 to 4.00
            $table->string('model')->default('tts-1')->after('speed'); // tts-1 or tts-1-hd
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tts_generations', function (Blueprint $table) {
            $table->dropColumn(['speed', 'model']);
        });
    }
};
