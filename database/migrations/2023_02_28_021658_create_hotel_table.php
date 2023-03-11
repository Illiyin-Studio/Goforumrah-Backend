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
        Schema::create('hotel', function (Blueprint $table) {
            $table->increments('id_hotel');
            $table->unsignedInteger('id_hotel_business');
            $table->foreign('id_hotel_business')->references('id_hotel_business')->on('hotel_business');
            $table->unsignedInteger('id_hotel_category');
            $table->foreign('id_hotel_category')->references('id_hotel_category')->on('hotel_category');
            $table->smallInteger('type_hotel')->default(1);
            $table->string('property_name');
            $table->double('star_rating');
            $table->string('contact_name');
            $table->string('phone');
            $table->string('alternative_phone')->nullable();
            $table->smallInteger('multiple_hotel')->default(0);
            $table->string('street_address');
            $table->string('street_address2')->nullable();
            $table->string('country');
            $table->string('city');
            $table->string('postcode');
            $table->integer('viewed')->default(0);
            $table->smallInteger('draft')->default(0);
            $table->smallInteger('status')->default(0);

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
        Schema::dropIfExists('hotel');
    }
};
