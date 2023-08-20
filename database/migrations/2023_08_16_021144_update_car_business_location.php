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
        Schema::table('car_business_location', function (Blueprint $table) {
            $table->string('emergency_contact')->nullable()->change();
            $table->string('long')->nullable()->after('emergency_contact');
            $table->renameColumn('address_line1', 'location_name');
            $table->renameColumn('address_line2', 'address_line');
            $table->renameColumn('direction', 'city');
            $table->renameColumn('emergency_contact', 'lat');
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
