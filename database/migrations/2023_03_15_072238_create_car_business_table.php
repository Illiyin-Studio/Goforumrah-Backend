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
        Schema::create('car_business', function (Blueprint $table) {
            $table->increments('id_car_business');
            $table->string('firstname');
            $table->string('lastname');
            $table->string('email');
            $table->string('phone');
            $table->string('password');
            $table->smallInteger('status')->default(0);
            $table->smallInteger('completeness_status')->default(1);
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
        Schema::dropIfExists('car_business');
    }
};
