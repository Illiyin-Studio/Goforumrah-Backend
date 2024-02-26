<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('price_calculation', function (Blueprint $table) {
            $table->smallIncrements('id_price_calculation');
            $table->float('commission_rate');
            $table->float('processing_fee_rate');
            $table->float('sales_marketing_cost_rate');
            $table->float('profit_margin_rate');
            $table->float('selling_rate_discount');

            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('price_calculation');
    }
};
