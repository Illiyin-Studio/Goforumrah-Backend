<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBookingPayment extends Model
{
    protected $table = 'car_booking_payment';
    protected $primaryKey = 'id_car_booking_payment';
    protected $fillable = ['id_car_booking_payment','id_car_booking','card_name','card_number','card_type',
        'expired_date','cvv','soft_delete'];
}
