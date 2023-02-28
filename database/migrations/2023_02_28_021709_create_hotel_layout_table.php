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
        Schema::create('hotel_layout', function (Blueprint $table) {
            $table->increments('id_hotel_layout');
            $table->unsignedInteger('id_hotel');
            $table->foreign('id_hotel')->references('id_hotel')->on('hotel');
            $table->string('room_name');
            $table->string('room_type');
            $table->integer('number_of_room');
            $table->string('smoking_policy');
            $table->integer('guest_count');
            $table->string('room_size');
            $table->double('price');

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
        Schema::dropIfExists('hotel_layout');
    }
};
