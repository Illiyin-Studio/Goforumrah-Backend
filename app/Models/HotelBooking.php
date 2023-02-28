<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBooking extends Model
{
    protected $table = 'hotel_booking';
    protected $primaryKey = 'id_hotel_booking';
    protected $fillable = ['id_hotel_booking','id_customer','id_hotel','checkin','checkout','title','fullname',
        'country','phone','email','guest_title','guest_fullname','status','soft_delete'];
}
