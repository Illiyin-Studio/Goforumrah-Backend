<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelTermsPayment extends Model
{
    protected $table = 'hotel_terms_payment';
    protected $fillable = ['discount_from_bookingdotcom'];
}
