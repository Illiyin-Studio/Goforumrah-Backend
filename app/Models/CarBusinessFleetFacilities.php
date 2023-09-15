<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBusinessFleetFacilities extends Model
{
    protected $table = 'car_business_fleet_facilities';
    protected $primaryKey = 'id_fleet_facilities';
    protected $fillable = ['id_fleet_facilities','id_car_facilities','id_car_business_fleet','status',
        'amount','soft_delete'];
}
