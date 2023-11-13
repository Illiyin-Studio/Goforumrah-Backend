<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'customer';
    protected $primaryKey = 'id_customer';
    protected $fillable = [
        'id_customer', 'gsocial_ids', 'fsocial_ids', 'type_login', 'type_customer', 'agency_name',
        'email', 'phone', 'password', 'status', 'email_code', 'phone_code', 'forgot_password', 'note', 'soft_delete'
    ];

    public function CustomerPersonal()
    {
        return $this->belongsTo('App\Models\CustomerPersonal', 'id_customer', 'id_customer');
    }

    public function HotelReview()
    {
        return $this->hasOne(HotelReview::class, 'id_customer', 'id_customer');
    }

    public function CarReview()
    {
        return $this->hasOne(CarReview::class, 'id_customer', 'id_customer');
    }
}
