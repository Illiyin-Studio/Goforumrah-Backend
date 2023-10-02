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
        Schema::create('car_business_policies_individual', function (Blueprint $table) {
            $table->increments('id_policies_individual');
            $table->unsignedInteger('id_car_business');
            $table->foreign('id_car_business')->references('id_car_business')->on('car_business');
            $table->string('file');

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
        Schema::dropIfExists('car_business_policies_individual');
    }
};
