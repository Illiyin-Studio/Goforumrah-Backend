<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarAllocation extends Model
{
    protected $table = 'car_allocation';
    protected $primaryKey = 'id_car_allocation';
    protected $fillable = ['id_car_allocation','id_car_business_fleet','total_car','booked','date',
        'status_available','price','soft_delete'];

}
