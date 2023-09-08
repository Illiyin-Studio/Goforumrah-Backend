<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightBooking extends Model
{
    // use HasFactory;
    protected $table = 'flight_booking';
    protected $primaryKey = 'id_flight_booking';
    protected $fillable = ['id_flight_booking','id_customer','mfref','soft_delete'];

    public function Customer()
    {
        return $this->hasOne('App\Models\Customer','id_customer','id_customer');
    }
}
