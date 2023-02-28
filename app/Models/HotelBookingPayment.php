<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBookingPayment extends Model
{
    protected $table = 'hotel_booking_payment';
    protected $primaryKey = 'id_hotel_booking_payment';
    protected $fillable = ['id_hotel_booking_payment','id_hotel_booking','card_name','card_number','card_type',
        'expired_date','cvv','soft_delete'];
}
