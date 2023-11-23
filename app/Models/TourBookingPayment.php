<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TourBookingPayment extends Model
{
    use HasFactory;
    protected $table = 'tour_booking_payment';
    protected $primaryKey = 'id_tour_booking_payment';
    protected $fillable = [
        'id_tour_booking_payment', 'id_tour_booking', 'card_name', 'card_number', 'card_type', 'ccv', 'soft_delete'
    ];
}
