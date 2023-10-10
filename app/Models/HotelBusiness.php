<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBusiness extends Model
{
    protected $table = 'hotel_business';
    protected $primaryKey = 'id_hotel_business';
    protected $fillable = ['id_hotel_business','firstname','lastname','email','username','phone','password',
        'status','email_code','phone_code','forgot_password','device_info','location_info','soft_delete'];
}
