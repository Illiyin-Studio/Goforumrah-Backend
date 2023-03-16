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
        Schema::create('car_business_company_details', function (Blueprint $table) {
            $table->increments('id_car_business_company_details');
            $table->unsignedInteger('id_car_business');
            $table->foreign('id_car_business')->references('id_car_business')->on('car_business');
            $table->string('company_name');
            $table->string('trading_as');
            $table->string('country');
            $table->string('currency');
            $table->string('language');
            $table->string('vat_number')->nullable();
            $table->string('registration_number')->nullable();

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
        Schema::dropIfExists('car_business_company_details');
    }
};
