<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::dropIfExists('flight_booking_payments');
        Schema::dropIfExists('flight_booking_passengers');
        Schema::dropIfExists('flight_booking');

        Schema::create('flight_booking', function (Blueprint $table) {
            $table->increments('id_flight_booking');
            $table->unsignedInteger('id_customer');
            $table->string('booking_reference')->unique();
            $table->string('external_booking_id')->nullable();
            $table->string('airline_name')->nullable();
            $table->string('flight_number')->nullable();
            $table->string('origin')->nullable();
            $table->string('destination')->nullable();
            $table->dateTime('departure_time')->nullable();
            $table->dateTime('arrival_time')->nullable();
            $table->decimal('total_price', 15, 2)->default(0);
            $table->string('currency', 10)->default('IDR');
            $table->string('status')->default('pending');
            $table->dateTime('payment_deadline');
            $table->string('contact_fullname');
            $table->string('contact_email');
            $table->string('contact_phone');
            $table->string('mfref')->nullable();
            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();

            $table->foreign('id_customer')->references('id_customer')->on('customer');
        });

        Schema::create('flight_booking_passengers', function (Blueprint $table) {
            $table->increments('id_flight_passenger');
            $table->integer('id_flight_booking')->unsigned();
            $table->string('title');
            $table->string('firstname');
            $table->string('lastname');
            $table->string('identity_number')->nullable();
            $table->string('nationality')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->date('passport_expiry')->nullable();
            $table->enum('passenger_type', ['adult', 'child', 'infant']);
            $table->timestamps();

            $table->foreign('id_flight_booking')->references('id_flight_booking')->on('flight_booking')->onDelete('cascade');
        });

        Schema::create('flight_booking_payments', function (Blueprint $table) {
            $table->increments('id_flight_payment');
            $table->integer('id_flight_booking')->unsigned();
            $table->decimal('amount', 15, 2);
            $table->string('payment_method');
            $table->string('transaction_id')->nullable();
            $table->string('status')->default('success');
            $table->timestamps();

            $table->foreign('id_flight_booking')->references('id_flight_booking')->on('flight_booking')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::dropIfExists('flight_booking_payments');
        Schema::dropIfExists('flight_booking_passengers');
        Schema::dropIfExists('flight_booking');
    }
};