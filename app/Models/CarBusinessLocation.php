<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBusinessLocation extends Model
{
    protected $table = 'car_business_location';
    protected $primaryKey = 'id_car_business_location';
    protected $fillable = ['id_car_business_location','id_car_business','address_line1','address_line2','direction',
    'region','postcode','emergency_contact','soft_delete'];
}