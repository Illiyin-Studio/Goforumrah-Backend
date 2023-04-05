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
        Schema::create('car_business_fleet', function (Blueprint $table) {
            $table->increments('id_car_business_fleet');
            $table->unsignedInteger('id_car_business');
            $table->foreign('id_car_business')->references('id_car_business')->on('car_business');
            $table->string('fuel_type');
            $table->string('car_brand');
            $table->string('model');
            $table->string('edition');
            $table->string('transmission');
            $table->smallInteger('aircon')->default(0);
            $table->integer('quantity')->default(0);
            $table->integer('total_car')->nullable();
            $table->double('price')->nullable();
            $table->double('price_pay')->nullable();
            $table->integer('rented_count')->default(0);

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
        Schema::dropIfExists('car_business_fleet');
    }
};
