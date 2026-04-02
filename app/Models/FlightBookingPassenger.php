<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlightBookingPassenger extends Model
{
    protected $table = 'flight_booking_passengers';
    protected $primaryKey = 'id_flight_passenger';
    protected $fillable = [
        'id_flight_booking',
        'title',
        'firstname',
        'lastname',
        'identity_number',
        'nationality',
        'passenger_type'
    ];

    public function Booking()
    {
        return $this->belongsTo(FlightBooking::class, 'id_flight_booking', 'id_flight_booking');
    }
}