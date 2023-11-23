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
        Schema::create('tour_booking_payment', function (Blueprint $table) {
            $table->increments('id_tour_booking_payment');
            $table->unsignedInteger('id_tour_booking');
            $table->string('card_name');
            $table->string('card_number');
            $table->string('card_type');
            $table->string('ccv');


            $table->foreign('id_tour_booking')->references('id_tour_booking')->on('tour_booking');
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
        Schema::dropIfExists('tour_booking_payment');
    }
};
