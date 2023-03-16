<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBusinessWorkingTime extends Model
{
    protected $table = 'car_business_working_time';
    protected $primaryKey = 'id_car_business_working_time';
    protected $fillable = ['id_car_business_working_time','id_car_business','day_name','status','from','to','soft_delete'];
}