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
        Schema::table('expenses', function (Blueprint $table) {
            // Campos para manejar compras a meses sin intereses (MSI)
            $table->boolean('is_installment')->default(false)->after('status'); // Si es compra a meses
            $table->integer('installments_total')->nullable()->after('is_installment'); // Total de meses (3, 6, 9, 12, 18, 24)
            $table->integer('installments_paid')->default(0)->after('installments_total'); // Meses pagados
            $table->decimal('installment_amount', 10, 2)->nullable()->after('installments_paid'); // Monto mensual
            $table->date('installment_start_date')->nullable()->after('installment_amount'); // Fecha inicio de pagos
            $table->date('next_installment_date')->nullable()->after('installment_start_date'); // Próxima fecha de pago
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn([
                'is_installment',
                'installments_total',
                'installments_paid',
                'installment_amount',
                'installment_start_date',
                'next_installment_date',
            ]);
        });
    }
};
