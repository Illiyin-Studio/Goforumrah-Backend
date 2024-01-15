<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBooking extends Model
{
    protected $table = 'car_booking';
    protected $primaryKey = 'id_car_booking';
    protected $fillable = ['id_car_booking','id_customer','id_car_business_fleet','title','payment_intent','fullname','country','phone',
        'email','passenger_title','passenger_firstname','passenger_lastname','passenger_nationality','passenger_datebirth',
        'passenger_passport','passenger_issued_date','passenger_issueing_country','passenger_expiry_date','insurance',
        'smoking','personal_request','pickup','dropoff','pickup_date_time','dropoff_date_time','total_day_for_rent',
        'total_price','status','reservation_status','note','soft_delete'];

    public function CarBusinessFleet()
    {
        return $this->hasOne('App\Models\CarBusinessFleet','id_car_business_fleet','id_car_business_fleet');
    }

    public function CarReview()
    {
        return $this->hasOne('App\Models\CarReview','id_car_booking','id_car_booking');
    }
}
