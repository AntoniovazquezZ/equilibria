<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropColumn(['content', 'notes']);
            $table->json('data')->nullable()->after('channel');
        });
    }

    public function down(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropColumn('data');
            $table->longText('content')->nullable();
            $table->text('notes')->nullable();
        });
    }
};
