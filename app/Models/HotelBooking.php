<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBooking extends Model
{
    protected $table = 'hotel_booking';
    protected $primaryKey = 'id_hotel_booking';
    protected $fillable = ['id_hotel_booking','id_customer','id_hotel','checkin','checkout','title','fullname',
        'country','phone','email','guest_title','guest_fullname','status','note','soft_delete'];

    public function HotelBookingSpecialRequest()
    {
        return $this->hasMany('App\Models\HotelBookingSpecialRequest','id_hotel_booking','id_hotel_booking');
    }
    public function HotelBookingPayment()
    {
        return $this->hasOne('App\Models\HotelBookingPayment','id_hotel_booking','id_hotel_booking');
    }
}
