<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBrands extends Model
{
    // use HasFactory;
    protected $table = 'car_brands';
    protected $primaryKey = 'id_car_brands';
    protected $fillable = ['id_car_brands','name_brand','icon','soft_delete'];
}
