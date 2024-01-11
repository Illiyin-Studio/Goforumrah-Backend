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
        Schema::table('car_business_policies_details', function (Blueprint $table) {
            $table->dropColumn('company_name');
            $table->dropColumn('trading_as');
            $table->dropColumn('country');
            $table->dropColumn('language');
            $table->dropColumn('vat_number');
            $table->dropColumn('registration_number');
            $table->string('policies_name')->nullable()->after('id_car_business');
            $table->longText('policies_description')->nullable()->after('policies_name');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('car_business_policies_details', function (Blueprint $table) {
            $table->string('registration_number')->nullable()->after('id_car_business');
            $table->string('vat_number')->nullable()->after('id_car_business');
            $table->string('language')->nullable()->after('id_car_business');
            $table->string('country')->nullable()->after('id_car_business');
            $table->string('trading_as')->nullable()->after('id_car_business');
            $table->string('company_name')->nullable()->after('id_car_business');
            $table->dropColumn('policies_name');
            $table->dropColumn('policies_description');
        });
    }
};
