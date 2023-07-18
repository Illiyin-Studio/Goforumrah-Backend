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
        Schema::create('customer_notification', function (Blueprint $table) {
            $table->increments('id_customer_notification');
            $table->unsignedInteger('id_customer');
            $table->foreign('id_customer')->references('id_customer')->on('customer');
            $table->smallInteger('pad_deal')->default(0);
            $table->smallInteger('pad_reward')->default(0);
            $table->smallInteger('pad_refer')->default(0);
            $table->smallInteger('pad_search')->default(0);
            $table->smallInteger('pad_direct')->default(0);
            $table->smallInteger('pas_business')->default(0);
            $table->smallInteger('pas_feedback')->default(0);
            $table->smallInteger('pas_product')->default(0);
            $table->smallInteger('pas_mission')->default(0);
            $table->smallInteger('gt_transport')->default(0);
            $table->smallInteger('gt_taxi')->default(0);
            $table->smallInteger('gt_cars')->default(0);
            $table->smallInteger('res_email')->default(0);
            $table->smallInteger('res_upcoming')->default(0);
            $table->smallInteger('res_review')->default(0);
            $table->smallInteger('res_offer')->default(0);
            $table->smallInteger('res_booking')->default(0);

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
        Schema::dropIfExists('customer_notification');
    }
};
