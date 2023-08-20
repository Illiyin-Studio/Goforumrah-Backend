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
        Schema::create('car_allocation', function (Blueprint $table) {
            $table->increments('id_car_allocation');
            $table->unsignedInteger('id_car_business_fleet');
            $table->foreign('id_car_business_fleet')->references('id_car_business_fleet')->on('car_business_fleet');
            $table->integer('total_car')->default(0);
            $table->integer('booked')->default(0);
            $table->smallInteger('status_available')->default(0);
            $table->date('date');
            $table->double('price')->nullable();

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
        Schema::dropIfExists('car_allocation');
    }
};
