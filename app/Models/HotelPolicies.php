<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelPolicies extends Model
{
    protected $table = 'hotel_policies';
    protected $primaryKey = 'id_hotel_policies';
    protected $fillable = ['id_hotel_policies','id_hotel','cancellation_day','protect_against','checkin_from',
        'checkin_to','checkout_from','checkout_to','children','pets','soft_delete'];
}
