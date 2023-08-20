<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarReview extends Model
{
    protected $table = 'car_review';
    protected $primaryKey = 'id_car_review';
    protected $fillable = ['id_car_review','id_customer','id_car_booking','star','staff','facilities','clean',
        'comfortable','money','condition','description','soft_delete'];

    public function Customer()
    {
        return $this->hasOne('App\Models\Customer','id_customer','id_customer')->select([
            'id_customer','email','phone'
        ]);
    }
    public function CarBooking()
    {
        return $this->hasOne('App\Models\CarBooking','id_car_booking','id_car_booking');
    }
}
