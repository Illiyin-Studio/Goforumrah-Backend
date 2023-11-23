<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TourPackagePlanLocation extends Model
{
    use HasFactory;
    protected $table = 'tour_package_plan_location';
    protected $primaryKey = 'id_tour_plan_location';
    protected $fillable = ['id_tour_plan_location', 'id_tour_plan', 'city', 'location', 'location_activity', 'order_day', 'soft_delete'];
}
