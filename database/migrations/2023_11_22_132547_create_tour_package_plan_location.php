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
        Schema::create('tour_package_plan_location', function (Blueprint $table) {
            $table->increments('id_tour_plan_location');
            $table->unsignedInteger('id_tour_plan');
            $table->string('city');
            $table->string('location');
            $table->text('location_activity');
            $table->smallInteger('order_day');

            $table->foreign('id_tour_plan')->references('id_tour_plan')->on('tour_package_plan');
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
        Schema::dropIfExists('tour_package_plan_location');
    }
};
