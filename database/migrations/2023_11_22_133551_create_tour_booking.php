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
        Schema::create('tour_booking', function (Blueprint $table) {
            $table->increments('id_tour_booking');
            $table->unsignedInteger('id_tour_package');
            $table->unsignedInteger('id_tour_plan');
            $table->string('fullname');
            $table->string('firstname');
            $table->string('lastname');
            $table->string('phone_number');
            $table->string('email_address');
            $table->string('region');
            $table->string('special_requirement');
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->smallInteger('number_of_tickets');
            $table->smallInteger('status');
            $table->string('total_price');


            $table->foreign('id_tour_package')->references('id_tour_package')->on('tour_package');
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
        Schema::dropIfExists('tour_booking');
    }
};
