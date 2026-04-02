<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
{
    Schema::table('car_business_location', function (Blueprint $table) {
        if (!Schema::hasColumn('car_business_location', 'city')) {
            $table->string('city')->nullable()->after('region');
        }
    });
}

    public function down()
    {
        Schema::table('car_business_location', function (Blueprint $table) {
            $table->dropColumn('city');
        });
    }
};