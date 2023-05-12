<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelAvailability extends Model
{
    protected $table = 'hotel_availability';
    protected $primaryKey = 'id_hotel_availability';
    protected $fillable = ['id_hotel_availability','id_hotel_layout','total_room','booked','date',
        'status_available','price','soft_delete'];

}
