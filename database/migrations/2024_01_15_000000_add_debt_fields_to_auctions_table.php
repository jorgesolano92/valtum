<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDebtFieldsToAuctionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('auctions', function (Blueprint $table) {
            // Campo para almacenar la deuda del crédito
            $table->decimal('debt_amount', 15, 2)->nullable()->after('appraisal_value');
            
            // Campo para almacenar el porcentaje de descuento sobre la tasación
            $table->decimal('discount_appraisal_percentage', 5, 2)->nullable()->after('debt_amount');
            
            // Campo para almacenar el porcentaje de descuento sobre la deuda
            $table->decimal('discount_debt_percentage', 5, 2)->nullable()->after('discount_appraisal_percentage');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('auctions', function (Blueprint $table) {
            $table->dropColumn([
                'debt_amount',
                'discount_appraisal_percentage', 
                'discount_debt_percentage'
            ]);
        });
    }
}
