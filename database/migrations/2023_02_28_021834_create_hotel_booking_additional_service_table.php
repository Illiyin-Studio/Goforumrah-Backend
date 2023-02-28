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
        Schema::create('hotel_booking_additional_service', function (Blueprint $table) {
            $table->increments('id_hotel_booking_additional_service');
            $table->unsignedInteger('id_hotel_booking');
            $table->foreign('id_hotel_booking')->references('id_hotel_booking')->on('hotel_booking');
            $table->integer('type_booking');
            $table->integer('id_booking');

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
        Schema::dropIfExists('hotel_booking_additional_service');
    }
};
