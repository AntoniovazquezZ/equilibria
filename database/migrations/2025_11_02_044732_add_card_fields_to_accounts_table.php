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
        Schema::table('accounts', function (Blueprint $table) {
            // Para tarjetas de crédito
            $table->decimal('credit_limit', 15, 2)->nullable()->after('current_balance'); // Límite de crédito
            $table->decimal('credit_used', 15, 2)->default(0)->after('credit_limit'); // Crédito usado
            $table->decimal('available_credit', 15, 2)->nullable()->after('credit_used'); // Crédito disponible (calculado)

            // Información adicional de tarjeta
            $table->string('card_last_four', 4)->nullable()->after('name'); // Últimos 4 dígitos
            $table->string('bank_name')->nullable()->after('card_last_four'); // Nombre del banco
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn([
                'credit_limit',
                'credit_used',
                'available_credit',
                'card_last_four',
                'bank_name'
            ]);
        });
    }
};
