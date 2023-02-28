<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelPhoto extends Model
{
    protected $table = 'hotel_photo';
    protected $primaryKey = 'id_hotel_photo';
    protected $fillable = ['id_hotel_photo','id_hotel','photo','soft_delete'];
}
