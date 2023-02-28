<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelAmenities extends Model
{
    protected $table = 'hotel_amenities';
    protected $primaryKey = 'id_hotel_amenities';
    protected $fillable = ['id_hotel_amenities','id_hotel','extra_bed','amenities_name','id_hotel_layout','soft_delete'];
}
