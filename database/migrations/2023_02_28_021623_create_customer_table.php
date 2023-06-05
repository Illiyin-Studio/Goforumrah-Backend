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
        Schema::create('customer', function (Blueprint $table) {
            $table->increments('id_customer');
            $table->string('gsocial_ids')->nullable();
            $table->string('fsocial_ids')->nullable();
            $table->smallInteger('type_login');
            $table->smallInteger('type_customer')->default(1);
            $table->string('agency_name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('phone')->nullable();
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
        Schema::dropIfExists('customer');
    }
};
