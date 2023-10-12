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
        Schema::create('job_descriptions', function (Blueprint $table) {
            $table->increments('id_description');
            $table->string('title');
            $table->longText('description');
            $table->smallInteger('column');
            $table->unsignedInteger('id_job');
            $table->smallInteger('soft_delete')->default(0);
            $table->foreign('id_job')->references('id_job')->on('job');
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
        Schema::dropIfExists('job_descriptions');
    }
};
