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
        'id_tour_booking', 'id_tour_package', 'id_tour_plan', 'id_customer', 'payment_intent', 'fullname', 'firstname', 'lastname', 'phone_number', 'region',
        'special_requirement', 'start_date', 'end_date', 'number_of_tickets', 'status', 'total_price', 'soft_delete'
    ];

    public function tourPackage(){
        return $this->hasOne(TourPackage::class ,'id_tour_package', 'id_tour_package');
    }

    public function Information(){
        return $this->hasMany(TourPackageInformation::class, 'id_tour_package', 'id_tour_package');
    }

    public function Photos(){
        return $this->hasMany(TourPackagePhotos::class , 'id_tour_package' , 'id_tour_package');
    }

    public function Facilities(){
        return $this->hasMany(TourPackageFacilities::class, 'id_tour_package', 'id_tour_package');
    }

    public function customer(){
        return $this->hasOne(CustomerPersonal::class, 'id_customer', 'id_tour_package');
    }

    public function tourPlan(){
        return $this->hasOne(TourPackagePlan::class , 'id_tour_plan', 'id_tour_plan');
    }
    public function tourPlanLocation(){
        return $this->hasMany(TourPackagePlanLocation::class, 'id_tour_plan', 'id_tour_plan')->groupBy('order_day');
    }

    public function tourReview(){
        return $this->hasOne(TourReview::class, 'id_tour_booking', 'id_tour_booking');
    }
}
