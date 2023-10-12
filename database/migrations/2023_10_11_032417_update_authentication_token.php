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
        Schema::table('authentication_token', function (Blueprint $table) {
            $table->smallInteger('online')->default(0)->after('token');
            $table->string('location_info')->nullable()->after('token');
            $table->string('device_info')->nullable()->after('token');
            $table->string('useragent_info')->nullable()->after('token');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
};
