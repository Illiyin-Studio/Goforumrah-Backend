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
        Schema::create('hotel_bed', function (Blueprint $table) {
            $table->increments('id_hotel_bed');
            $table->unsignedInteger('id_hotel_layout');
            $table->foreign('id_hotel_layout')->references('id_hotel_layout')->on('hotel_layout');
            $table->string('bed_type');
            $table->integer('amount');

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
        Schema::dropIfExists('hotel_bed');
    }
};
