<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarFacilities extends Model
{
    protected $table = 'car_facilities';
    protected $primaryKey = 'id_car_facilities';
    protected $fillable = ['id_car_facilities','name_facility','soft_delete'];
}
