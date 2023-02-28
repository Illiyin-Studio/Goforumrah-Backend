<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBookingAdditionalService extends Model
{
    protected $table = 'hotel_booking_additional_service';
    protected $primaryKey = 'id_hotel_booking_additional_service';
    protected $fillable = ['id_hotel_booking_additional_service','id_hotel_booking','type_booking','id_booking','soft_delete'];
}
