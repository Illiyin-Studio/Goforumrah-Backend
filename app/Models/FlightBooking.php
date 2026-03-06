<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightBooking extends Model
{
    use HasFactory;

    protected $table = 'flight_booking';
    protected $primaryKey = 'id_flight_booking';

    protected $fillable = [
        'id_customer',
        'booking_reference',
        'external_booking_id',
        'airline_name',
        'flight_number',
        'origin',
        'destination',
        'departure_time',
        'arrival_time',
        'total_price',
        'currency',
        'status',
        'payment_deadline',
        'contact_fullname',
        'contact_email',
        'contact_phone',
        'mfref',
        'soft_delete'
    ];

    protected $hidden = [
        'id_flight_booking',
    ];

    protected $casts = [
        'departure_time' => 'datetime',
        'arrival_time' => 'datetime',
        'payment_deadline' => 'datetime',
        'total_price' => 'decimal:2'
    ];

    public function Customer()
    {
        return $this->belongsTo(Customer::class, 'id_customer', 'id_customer');
    }

    public function Passengers()
    {
        return $this->hasMany(FlightBookingPassenger::class, 'id_flight_booking', 'id_flight_booking');
    }

    public function Payments()
    {
        return $this->hasMany(FlightBookingPayment::class, 'id_flight_booking', 'id_flight_booking');
    }
}
