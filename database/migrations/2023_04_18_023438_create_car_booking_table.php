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
        Schema::create('car_booking', function (Blueprint $table) {
            $table->increments('id_car_booking');
            $table->unsignedInteger('id_customer');
            $table->foreign('id_customer')->references('id_customer')->on('customer');
            $table->unsignedInteger('id_car_business_fleet');
            $table->foreign('id_car_business_fleet')->references('id_car_business_fleet')->on('car_business_fleet');
            $table->string('title');
            $table->string('fullname');
            $table->string('country');
            $table->string('phone');
            $table->string('email');
            $table->string('passenger_title')->nullable();
            $table->string('passenger_firstname')->nullable();
            $table->string('passenger_lastname')->nullable();
            $table->string('passenger_nationality')->nullable();
            $table->string('passenger_datebirth')->nullable();
            $table->string('passenger_passport')->nullable();
            $table->string('passenger_issued_date')->nullable();
            $table->string('passenger_issueing_country')->nullable();
            $table->string('passenger_expiry_date')->nullable();
            $table->smallInteger('insurance')->default(0);
            $table->smallInteger('smoking')->default(0);
            $table->string('personal_request')->nullable();
            $table->string('pickup');
            $table->string('dropoff');
            $table->dateTime('pickup_date_time');
            $table->dateTime('dropoff_date_time');
            $table->integer('total_day_for_rent');
            $table->double('total_price')->default(0);
            $table->smallInteger('status')->default(0);
            $table->smallInteger('reservation_status')->default(0);
            $table->string('note')->nullable();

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
        Schema::dropIfExists('car_booking');
    }
};
