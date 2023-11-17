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
        Schema::create('email_reply', function (Blueprint $table) {
            $table->increments('id_email_reply');
            $table->unsignedInteger('id_email');
            $table->unsignedSmallInteger('id_admin');
            $table->text('email_body');

            $table->foreign('id_email')->references('id_email')->on('email');
            $table->foreign('id_admin')->references('id_admin')->on('admin');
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
        Schema::dropIfExists('email_reply');
    }
};
