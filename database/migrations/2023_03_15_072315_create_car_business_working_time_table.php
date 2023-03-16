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
        Schema::create('car_business_working_time', function (Blueprint $table) {
            $table->increments('id_car_business_working_time');
            $table->unsignedInteger('id_car_business');
            $table->foreign('id_car_business')->references('id_car_business')->on('car_business');
            $table->string('day_name');
            $table->smallInteger('status')->default(0);
            $table->string('from')->nullable();
            $table->string('to')->nullable();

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
        Schema::dropIfExists('car_business_working_time');
    }
};
