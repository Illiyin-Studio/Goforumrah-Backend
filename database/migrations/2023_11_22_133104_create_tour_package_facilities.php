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
        Schema::create('tour_package_facilities', function (Blueprint $table) {
            $table->increments('id_tour_facility');
            $table->unsignedInteger('id_tour_package');
            $table->string('facility_name');
            $table->smallInteger('include_status');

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
        Schema::dropIfExists('tour_package_facilities');
    }
};
