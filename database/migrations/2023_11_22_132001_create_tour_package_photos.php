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
        Schema::create('tour_package_photos', function (Blueprint $table) {
            $table->increments('id_tour_photo');
            $table->unsignedInteger('id_tour_package');
            $table->string('photo');

            $table->foreign('id_tour_package')->references('id_tour_package')->on('tour_package');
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
        Schema::dropIfExists('tour_package_photos');
    }
};
