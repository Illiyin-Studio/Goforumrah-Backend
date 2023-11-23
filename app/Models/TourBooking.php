<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TourBooking extends Model
{
    use HasFactory;
    protected $table = 'tour_booking';
    protected $primaryKey = 'id_tour_booking';
    protected $fillable = [
        'id_tour_booking', 'id_tour_package', 'id_tour_plan', 'fullname', 'firstname', 'lastname', 'phone_number', 'region',
        'special_requirement', 'start_date', 'end_date', 'number_of_tickets', 'status', 'total_price', 'soft_delete'
    ];
}
