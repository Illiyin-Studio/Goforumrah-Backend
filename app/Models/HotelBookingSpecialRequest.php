<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBookingSpecialRequest extends Model
{
    protected $table = 'hotel_booking_special_request';
    protected $primaryKey = 'id_hotel_booking_special_request';
    protected $fillable = ['id_hotel_booking_special_request','id_hotel_booking','name','soft_delete'];
}
