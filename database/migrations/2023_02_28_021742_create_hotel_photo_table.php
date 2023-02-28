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
        Schema::create('hotel_photo', function (Blueprint $table) {
            $table->increments('id_hotel_photo');
            $table->unsignedInteger('id_hotel');
            $table->foreign('id_hotel')->references('id_hotel')->on('hotel');
            $table->string('photo');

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
        Schema::dropIfExists('hotel_photo');
    }
};
