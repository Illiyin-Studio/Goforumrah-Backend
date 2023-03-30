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
        Schema::create('hotel_booking', function (Blueprint $table) {
            $table->increments('id_hotel_booking');
            $table->unsignedInteger('id_customer');
            $table->foreign('id_customer')->references('id_customer')->on('customer');
            $table->unsignedInteger('id_hotel');
            $table->foreign('id_hotel')->references('id_hotel')->on('hotel');
            $table->unsignedInteger('id_hotel_layout');
            $table->foreign('id_hotel_layout')->references('id_hotel_layout')->on('hotel_layout');
            $table->dateTime('checkin');
            $table->dateTime('checkout');
            $table->string('title');
            $table->string('fullname');
            $table->string('country');
            $table->string('phone');
            $table->string('email');
            $table->string('guest_title');
            $table->string('guest_fullname');
            $table->double('price_amount')->nullable();
            $table->string('room_number')->nullable();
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
        Schema::dropIfExists('hotel_booking');
    }
};
