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
        Schema::create('tour_package_plan', function (Blueprint $table) {
            $table->increments('id_tour_plan');
            $table->unsignedInteger('id_tour_package');
            $table->string('type_plan');
            $table->string('plan_name');
            $table->string('price');
            $table->string('total_day');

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
        Schema::dropIfExists('tour_package_plan');
    }
};
