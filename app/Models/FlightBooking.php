<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightBooking extends Model
{
    // use HasFactory;
    protected $table = 'flight_booking';
    protected $primaryKey = 'id_flight_booking';
    protected $fillable = [
    'id_flight_booking', 
    'id_customer', 
    'id_flight',           // Relasi ke jadwal pesawat
    'booking_code',        // Kode PNR dari Maskapai
    'mfref',               // Referensi internal
    'contact_title', 
    'contact_fullname', 
    'contact_email', 
    'contact_phone',
    'total_price',
    'status', 
    'payment_status',
    'soft_delete'
];

// Relasi yang sebaiknya ditambahkan:
public function Flight() {
    return $this->belongsTo('App\Models\Flight', 'id_flight', 'id_flight');
}

public function Passengers() {
    return $this->hasMany('App\Models\FlightPassenger', 'id_flight_booking', 'id_flight_booking');
}

public function Payment() {
    return $this->hasOne('App\Models\FlightBookingPayment', 'id_flight_booking', 'id_flight_booking');
}
}
