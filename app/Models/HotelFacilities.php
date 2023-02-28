<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelFacilities extends Model
{
    protected $table = 'hotel_facilities';
    protected $primaryKey = 'id_hotel_facilities';
    protected $fillable = ['id_hotel_facilities','id_hotel','parking','breakfast','breakfast_price','languages',
        'facilities','soft_delete'];
}
