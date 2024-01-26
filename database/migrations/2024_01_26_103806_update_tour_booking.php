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
        Schema::table('tour_booking', function (Blueprint $table) {
            $table->smallInteger('id_customer')->nullable()->after('id_tour_plan');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('tour_booking', function (Blueprint $table) {
            $table->dropColumn('id_customer');
        });
    }
};
