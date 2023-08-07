<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelReview extends Model
{
    protected $table = 'hotel_review';
    protected $primaryKey = 'id_hotel_review';
    protected $fillable = ['id_hotel_review','id_customer','id_hotel_booking','star','staff','facilities','clean',
        'comfortable','money','location','description','soft_delete'];

    public function Customer()
    {
        return $this->hasOne('App\Models\Customer','id_customer','id_customer')->select([
            'id_customer','email','phone'
        ]);
    }
    public function HotelBooking()
    {
        return $this->hasOne('App\Models\HotelBooking','id_hotel_booking','id_hotel_booking');
    }
}
