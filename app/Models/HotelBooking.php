<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBooking extends Model
{
    protected $table = 'hotel_booking';
    protected $primaryKey = 'id_hotel_booking';
    protected $fillable = [
        'id_hotel_booking', 'id_customer', 'id_hotel', 'id_hotel_layout', 'checkin', 'checkout', 'title', 'fullname',
        'country', 'phone', 'email', 'guest_title', 'guest_fullname','adult_count' ,'children_count' , 'room_number', 'status', 'reservation_status', 'note', 'soft_delete'
    ];

    public function Customer()
    {
        return $this->hasOne('App\Models\Customer', 'id_customer', 'id_customer');
    }
    public function Hotel()
    {
        return $this->hasOne('App\Models\Hotel', 'id_hotel', 'id_hotel');
    }
    public function HotelBookingSpecialRequest()
    {
        return $this->hasMany('App\Models\HotelBookingSpecialRequest', 'id_hotel_booking', 'id_hotel_booking');
    }
    public function HotelBookingPayment()
    {
        return $this->hasOne('App\Models\HotelBookingPayment', 'id_hotel_booking', 'id_hotel_booking');
    }
    public function HotelLayout()
    {
        return $this->hasOne('App\Models\HotelLayout', 'id_hotel_layout', 'id_hotel_layout');
    }
    public function HotelReview()
    {
        return $this->hasOne('App\Models\HotelReview', 'id_hotel_booking', 'id_hotel_booking');
    }
    public function HotelPhoto()
    {
        return $this->hasMany('App\Models\HotelPhoto', 'id_hotel', 'id_hotel');
    }
}
