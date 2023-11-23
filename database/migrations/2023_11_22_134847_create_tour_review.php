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
        Schema::create('tour_review', function (Blueprint $table) {
            $table->increments('id_tour_review');
            $table->unsignedInteger('id_customer');
            $table->unsignedInteger('id_tour_booking');
            $table->float('star');
            $table->text('description');

            $table->foreign('id_customer')->references('id_customer')->on('customer');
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
        Schema::dropIfExists('tour_review');
    }
};
