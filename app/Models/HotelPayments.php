<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelPayments extends Model
{
    protected $table = 'hotel_payments';
    protected $primaryKey = 'id_hotel_payments';
    protected $fillable = ['id_hotel_payments','id_hotel','payments','commision_name','payment_address','soft_delete'];
}
