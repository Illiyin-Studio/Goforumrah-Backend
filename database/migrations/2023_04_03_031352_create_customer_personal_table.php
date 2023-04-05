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
        Schema::create('customer_personal', function (Blueprint $table) {
            $table->increments('id_customer_personal');
            $table->unsignedInteger('id_customer');
            $table->foreign('id_customer')->references('id_customer')->on('customer');
            $table->string('title')->nullable();
            $table->string('fullname')->nullable();
            $table->string('email')->nullable();
            $table->smallInteger('email_status')->default(0);
            $table->string('phone')->nullable();
            $table->string('nationality')->nullable();
            $table->date('birth')->nullable();
            $table->string('country')->nullable();
            $table->string('gender')->nullable();
            $table->longText('address')->nullable();
            $table->string('city')->nullable();
            $table->string('postcode')->nullable();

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
        Schema::dropIfExists('customer_personal');
    }
};
