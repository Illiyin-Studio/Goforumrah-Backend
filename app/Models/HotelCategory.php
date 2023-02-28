<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelCategory extends Model
{
    protected $table = 'hotel_category';
    protected $primaryKey = 'id_hotel_category';
    protected $fillable = ['id_hotel_category','name','detail','icon','icon_name','soft_delete'];
}
