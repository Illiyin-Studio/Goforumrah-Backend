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
        Schema::create('email_photos', function (Blueprint $table) {
            $table->smallIncrements('id_email_photos');
            $table->unsignedInteger('id_email');
            $table->string('photo');

            $table->foreign('id_email')->references('id_email')->on('email');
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
        Schema::dropIfExists('email_photos');
    }
};
