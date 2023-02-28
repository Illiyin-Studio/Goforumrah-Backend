<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBed extends Model
{
    protected $table = 'hotel_bed';
    protected $primaryKey = 'id_hotel_bed';
    protected $fillable = ['id_hotel_bed','id_hotel_layout','bed_type','amount','soft_delete'];
}
