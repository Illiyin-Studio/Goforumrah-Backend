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
        Schema::create('car_business_fleet_facilities', function (Blueprint $table) {
            $table->increments('id_fleet_facilities');
            $table->unsignedInteger('id_car_facilities');
            $table->foreign('id_car_facilities')->references('id_car_facilities')->on('car_facilities');
            $table->unsignedInteger('id_car_business_fleet');
            $table->foreign('id_car_business_fleet')->references('id_car_business_fleet')->on('car_business_fleet');
            $table->smallInteger('status')->default(0);
            $table->string('amount')->nullable();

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
        Schema::dropIfExists('car_business_fleet_facilities');
    }
};
