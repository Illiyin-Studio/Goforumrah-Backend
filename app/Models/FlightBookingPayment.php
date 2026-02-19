<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightBookingPayment extends Model
{
    use HasFactory;

    protected $table = 'flight_booking_payments';
    protected $primaryKey = 'id_flight_payment';

    protected $fillable = [
        'id_flight_booking',
        'amount',
        'payment_method',
        'transaction_id',
        'status'
    ];

    public function FlightBooking()
    {
        return $this->belongsTo(FlightBooking::class, 'id_flight_booking', 'id_flight_booking');
    }
}
