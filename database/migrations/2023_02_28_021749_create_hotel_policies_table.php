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
        Schema::create('hotel_policies', function (Blueprint $table) {
            $table->increments('id_hotel_policies');
            $table->unsignedInteger('id_hotel');
            $table->foreign('id_hotel')->references('id_hotel')->on('hotel');
            $table->integer('cancellation_day');
            $table->integer('protect_against');
            $table->time('checkin_from');
            $table->time('checkin_to');
            $table->time('checkout_from');
            $table->time('checkout_to');
            $table->integer('children');
            $table->smallInteger('pets');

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
        Schema::dropIfExists('hotel_policies');
    }
};
