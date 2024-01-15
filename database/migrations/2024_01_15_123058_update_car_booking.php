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
        Schema::table('car_booking', function (Blueprint $table) {
            $table->string('payment_intent')->nullable()->after('id_car_business_fleet');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('car_booking', function (Blueprint $table) {
            $table->dropColumn('payment_intent');
        });
    }
};
