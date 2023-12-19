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
        Schema::table('hotel_booking', function (Blueprint $table) {
            $table->string('payment_intent')->nullable()->after('id_hotel_layout');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('hotel_booking', function (Blueprint $table) {
            $table->dropColumn('payment_intent');
        });
    }
};
