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
        Schema::create('hotel_review', function (Blueprint $table) {
            $table->increments('id_hotel_review');
            $table->unsignedInteger('id_customer');
            $table->foreign('id_customer')->references('id_customer')->on('customer');
            $table->unsignedInteger('id_hotel_booking');
            $table->foreign('id_hotel_booking')->references('id_hotel_booking')->on('hotel_booking');
            $table->float('star')->default(0);
            $table->float('staff')->default(0);
            $table->float('facilities')->default(0);
            $table->float('clean')->default(0);
            $table->float('comfortable')->default(0);
            $table->float('money')->default(0);
            $table->float('location')->default(0);
            $table->string('description')->nullable();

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
        Schema::dropIfExists('hotel_review');
    }
};
