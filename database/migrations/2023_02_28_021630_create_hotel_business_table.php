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
        Schema::create('hotel_business', function (Blueprint $table) {
            $table->increments('id_hotel_business');
            $table->string('firstname');
            $table->string('lastname');
            $table->string('email');
            $table->string('username');
            $table->string('phone');
            $table->string('password');
            $table->smallInteger('status')->default(0);
            $table->string('email_code')->nullable();
            $table->string('phone_code')->nullable();
            $table->string('forgot_password')->nullable();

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
        Schema::dropIfExists('hotel_business');
    }
};
