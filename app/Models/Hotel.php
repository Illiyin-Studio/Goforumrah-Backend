<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hotel extends Model
{
    protected $table = 'hotel';
    protected $primaryKey = 'id_hotel';
    protected $fillable = ['id_hotel','id_hotel_business','id_hotel_category','type_hotel','property_name','star_rating','contact_name',
        'phone','alternative_phone','multiple_hotel','street_address','street_address2','country','city',
        'postcode','draft','status','soft_delete'];
}
