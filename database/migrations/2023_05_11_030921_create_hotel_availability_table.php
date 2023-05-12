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
        Schema::create('hotel_availability', function (Blueprint $table) {
            $table->increments('id_hotel_availability');
            $table->unsignedInteger('id_hotel_layout');
            $table->foreign('id_hotel_layout')->references('id_hotel_layout')->on('hotel_layout');
            $table->integer('total_room')->default(0);
            $table->integer('booked')->default(0);
            $table->smallInteger('status_available')->default(0);
            $table->date('date');
            $table->double('price')->nullable();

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
        Schema::dropIfExists('hotel_availability');
    }
};
