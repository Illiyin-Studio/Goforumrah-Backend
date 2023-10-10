<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBusiness extends Model
{
    protected $table = 'car_business';
    protected $primaryKey = 'id_car_business';
    protected $fillable = ['id_car_business','firstname','lastname','email','phone','password','status',
    'new_reservation','completeness_status','email_code','phone_code','forgot_password','device_info',
    'location_info','soft_delete'];

    public function CompanyDetail()
    {
        return $this->belongsTo('App\Models\CarBusinessCompanyDetails','id_car_business','id_car_business');
    }
    public function CarFleet()
    {
        return $this->hasMany('App\Models\CarBusinessFleet','id_car_business','id_car_business');
    }
    public function CarLocation()
    {
        return $this->belongsTo('App\Models\CarBusinessLocation','id_car_business','id_car_business');
    }
}