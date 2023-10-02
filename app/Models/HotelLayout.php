<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelLayout extends Model
{
    protected $table = 'hotel_layout';
    protected $primaryKey = 'id_hotel_layout';
    protected $fillable = ['id_hotel_layout','id_hotel','room_name','room_type','number_of_room',
        'smoking_policy','guest_count','room_size','price','soft_delete'];

    public function HotelBed()
    {
        return $this->hasMany('App\Models\HotelBed','id_hotel_layout','id_hotel_layout')->where('hotel_bed.soft_delete', 0);
    }
    public function HotelLayoutPhoto()
    {
        return $this->hasMany('App\Models\HotelLayoutPhoto','id_hotel_layout','id_hotel_layout')->where('hotel_layout_photo.soft_delete', 0);
    }
    public function Amenities()
    {
        return $this->hasMany('App\Models\HotelAmenities','id_hotel_layout','id_hotel_layout')->where('hotel_amenities.soft_delete', 0);
    }
}
