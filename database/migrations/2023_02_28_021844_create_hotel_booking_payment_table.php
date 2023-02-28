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
        Schema::create('hotel_booking_payment', function (Blueprint $table) {
            $table->increments('id_hotel_booking_payment');
            $table->unsignedInteger('id_hotel_booking');
            $table->foreign('id_hotel_booking')->references('id_hotel_booking')->on('hotel_booking');
            $table->string('card_name');
            $table->string('card_number');
            $table->string('card_type');
            $table->string('expired_date');
            $table->string('cvv');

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
        Schema::dropIfExists('hotel_booking_payment');
    }
};
