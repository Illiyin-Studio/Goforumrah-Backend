<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarBusinessFleet extends Model
{
    protected $table = 'car_business_fleet';
    protected $primaryKey = 'id_car_business_fleet';
    protected $fillable = [
        'id_car_business_fleet', 'id_car_business', 'fuel_type', 'car_brand', 'model', 'edition',
        'transmission', 'aircon', 'quantity', 'total_car', 'price', 'price_pay', 'soft_delete'
    ];

    public function Photo()
    {
        return $this->hasOne(CarBusinessFleetPhoto::class, 'id_car_business_fleet')->where('soft_delete' , 0);
    }

    public function Photos()
    {
        return $this->hasMany(CarBusinessFleetPhoto::class, 'id_car_business_fleet')->where('soft_delete' , 0);
    }

    public function CarCompany()
    {
        return $this->hasOne(CarBusinessCompanyDetails::class, 'id_car_business', 'id_car_business');
    }

    public function Facilities()
{
    return $this->hasMany(CarBusinessFleetFacilities::class, 'id_car_business_fleet')->where('soft_delete', 0);
}
}
