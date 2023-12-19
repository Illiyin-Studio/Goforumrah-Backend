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
            $table->integer('adult_count')->nullable()->after('guest_title');
            $table->integer('children_count')->nullable()->after('adult_count');
        });
    }

    /**tel
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('hotel_booking', function (Blueprint $table) {
            $table->dropColumn('adult_count');
            $table->dropColumn('children_count');
        });
    }
};
